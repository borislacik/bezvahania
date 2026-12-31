#!/usr/bin/env bash
# Runs in GitHub Actions: talks to the hosting over SSH. See docs/deploy.md.
#   run.sh check | deploy <package.tar.gz> <release> | rollback
# Reads the secrets of the GitHub environment "production" from environment variables.
set -euo pipefail
umask 077
cd "$(dirname "$0")/../.."

fail() { echo "::error::$*"; exit 1; }

DB_PORT="${DB_PORT:-3306}"
for name in SSH_HOST SSH_PORT SSH_USER SSH_PRIVATE_KEY SSH_KNOWN_HOSTS DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD; do
    [[ -n "${!name:-}" ]] || fail "Secret $name is missing in the GitHub environment \"production\"."
done

work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
printf '%s\n' "$SSH_PRIVATE_KEY" | tr -d '\r' > "$work/key"
printf '%s\n' "$SSH_KNOWN_HOSTS" | tr -d '\r' > "$work/known_hosts"
cat > "$work/config" <<CONFIG
Host production
    HostName $SSH_HOST
    Port $SSH_PORT
    User $SSH_USER
    IdentityFile $work/key
    IdentitiesOnly yes
    UserKnownHostsFile $work/known_hosts
    StrictHostKeyChecking yes
    BatchMode yes
    ConnectTimeout 20
    ServerAliveInterval 15
CONFIG

remote() { ssh -F "$work/config" production "bash bezvahania.sk/app/remote.sh $*" < /dev/null; }
upload() { ssh -F "$work/config" production "umask 077; cat > bezvahania.sk/app/incoming/$2" < "$1"; }

upload_env() {
    cp deploy/production.env "$work/env"
    for name in DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD; do
        [[ "${!name}" != *"'"* && "${!name}" != *$'\n'* ]] || fail "Secret $name must not contain an apostrophe or a line break."
        printf "%s='%s'\n" "$name" "${!name}" >> "$work/env"
    done
    # Optional: the calendar is off without them.
    if [[ -n "${GOOGLE_CALENDAR_ID:-}${GOOGLE_CALENDAR_KEY:-}" ]]; then
        [[ "${GOOGLE_CALENDAR_ID:-}" =~ ^[A-Za-z0-9._%+@-]+$ ]] || fail "Secret GOOGLE_CALENDAR_ID is missing or is not a calendar ID."
        [[ "${GOOGLE_CALENDAR_KEY:-}" == *'"private_key"'* && "$GOOGLE_CALENDAR_KEY" == *'"client_email"'* ]] \
            || fail "Secret GOOGLE_CALENDAR_KEY must contain the whole JSON key file of the service account."
        printf "GOOGLE_CALENDAR_ID='%s'\nGOOGLE_CALENDAR_CREDENTIALS='%s'\n" \
            "$GOOGLE_CALENDAR_ID" "$(printf '%s' "$GOOGLE_CALENDAR_KEY" | base64 | tr -d '\n')" >> "$work/env"
    fi
    upload "$work/env" env
}

# Waits until the site really answers from the given release (PHP caches paths for up to 2 minutes).
smoke_test() {
    local release="$1" deadline=$((SECONDS + 240)) url
    for url in https://bezvahania.sk/up https://bezvahania.sk/ https://admin.bezvahania.sk/login; do
        until curl -fsS -m 20 -o "$work/body" -D "$work/headers" "$url" 2> "$work/error" \
            && grep -qix "x-release: $release" <<< "$(tr -d '\r' < "$work/headers")"; do
            if ((SECONDS > deadline)); then
                echo "Smoke test failed: $url"
                head -n 1 "$work/headers" || true
                cat "$work/error"
                return 1
            fi
            sleep 5
        done
        echo "OK $url"
        if [[ "$url" == "https://bezvahania.sk/" ]]; then
            local asset
            asset=$(grep -m1 -oE 'https://bezvahania\.sk/build/assets/[^"]+\.css' "$work/body" | sed -n 1p || true)
            if [[ -z "$asset" ]] || ! curl -fsS -m 20 -o /dev/null "$asset"; then
                echo "Stylesheet is not available"
                return 1
            fi
            echo "OK stylesheet"
        fi
    done
}

# The script is stored on the server first, so no command inside it can read the rest of it from the SSH input.
ssh -F "$work/config" production 'umask 022; mkdir -p bezvahania.sk/app && cat > bezvahania.sk/app/remote.sh' < scripts/deploy/remote.sh
remote setup
case "${1:-}" in
    check)
        upload_env
        remote check
        ;;
    deploy)
        package="$2" release="$3"
        upload "$package" "$release.tar.gz"
        upload_env
        remote deploy "$release"
        if ! smoke_test "$release"; then
            remote rollback || echo "::error::Automatic rollback was not possible."
            fail "Release $release did not pass the smoke test."
        fi
        remote confirm "$release"
        ;;
    rollback)
        output=$(remote rollback)
        echo "$output"
        smoke_test "$(sed -n 's/^release=//p' <<< "$output")"
        ;;
    *) fail "Unknown command" ;;
esac
