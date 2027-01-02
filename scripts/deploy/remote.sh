#!/usr/bin/env bash
# Runs ON THE HOSTING (uploaded over SSH by scripts/deploy/run.sh). See docs/deploy.md.
#   remote.sh setup               create the directories
#   remote.sh check               verify PHP, database login and web roots, change nothing else
#   remote.sh deploy <release>    install app/incoming/<release>.tar.gz and switch to it
#   remote.sh confirm <release>   mark a release as healthy and remove old ones
#   remote.sh rollback            switch back to the previous healthy release
set -euo pipefail
umask 077

SITE="${SITE_DIR:-$HOME/bezvahania.sk}"
APP="$SITE/app"
PHP="${PHP_BIN:-/usr/bin/php8.6}"
ENV_FILE="$APP/shared/.env"
KEEP_RELEASES=5
KEEP_BACKUPS=10

log() { echo "[remote] $*"; }
fail() { echo "[remote] ERROR: $*" >&2; exit 1; }

# Values in .env are always written as KEY='value'.
env_value() { sed -n "s/^$1='\(.*\)'\$/\1/p" "$ENV_FILE" | tail -n1; }

setup() {
    mkdir -p "$APP"/{releases,incoming,backups,replaced} \
        "$APP"/shared/storage/{logs,app/public,app/private,framework/cache/data,framework/cache/locks,framework/sessions,framework/views}
    # The web server must be able to walk through these; private data stays closed.
    chmod 755 "$APP" "$APP/releases" "$APP/shared" "$APP/shared/storage" "$APP/shared/storage/app" "$APP/shared/storage/app/public"
    chmod 700 "$APP/incoming" "$APP/backups" "$APP/replaced"
}

install_env() {
    local incoming="$APP/incoming/env" key
    [[ -f "$incoming" ]] || fail "settings were not uploaded"
    key=$([[ -f "$ENV_FILE" ]] && env_value APP_KEY || true)
    if [[ -z "$key" ]]; then
        log "generating APP_KEY (first installation)"
        key="base64:$("$PHP" -r 'echo base64_encode(random_bytes(32));')"
    fi
    printf "APP_KEY='%s'\n" "$key" >> "$incoming"

    # Keys for phone notifications. They must never change, or every phone has to turn notifications on again.
    local public private
    public=$([[ -f "$ENV_FILE" ]] && env_value VAPID_PUBLIC_KEY || true)
    private=$([[ -f "$ENV_FILE" ]] && env_value VAPID_PRIVATE_KEY || true)
    if [[ -z "$public" || -z "$private" ]]; then
        log "generating keys for phone notifications"
        read -r public private < <("$PHP" -r '
            $key = openssl_pkey_get_details(openssl_pkey_new(["private_key_type" => OPENSSL_KEYTYPE_EC, "curve_name" => "prime256v1"]))["ec"];
            [$x, $y, $d] = array_map(fn ($part) => str_pad($part, 32, "\0", STR_PAD_LEFT), [$key["x"], $key["y"], $key["d"]]);
            $encode = fn ($value) => rtrim(strtr(base64_encode($value), "+/", "-_"), "=");
            echo $encode("\x04".$x.$y), " ", $encode($d), "\n";')
        [[ ${#public} -eq 87 && ${#private} -eq 43 ]] || fail "could not generate keys for phone notifications"
    fi
    printf "VAPID_PUBLIC_KEY='%s'\nVAPID_PRIVATE_KEY='%s'\n" "$public" "$private" >> "$incoming"
    chmod 600 "$incoming"
    mv -f "$incoming" "$ENV_FILE"
}

mysql_options() {
    local file password
    file=$(mktemp "$APP/incoming/my.XXXXXX")
    password=$(env_value DB_PASSWORD)
    password=${password//\\/\\\\}
    password=${password//\"/\\\"}
    printf '[client]\nhost="%s"\nport="%s"\nuser="%s"\npassword="%s"\n' \
        "$(env_value DB_HOST)" "$(env_value DB_PORT)" "$(env_value DB_USERNAME)" "$password" > "$file"
    echo "$file"
}

check_database() {
    local options status=0
    options=$(mysql_options)
    mysql --defaults-extra-file="$options" --connect-timeout=10 "$(env_value DB_DATABASE)" -e 'SELECT 1' > /dev/null || status=$?
    rm -f "$options"
    [[ $status -eq 0 ]] || fail "cannot log in to the database, check the DB_* secrets"
    log "database login works"
}

# A web root may be replaced only if it is our link, empty, or holds just the Websupport placeholder page.
check_web_root() {
    local path="$SITE/$1" content
    [[ -L "$path" || ! -e "$path" ]] && return 0
    content=$(ls -A "$path")
    [[ -z "$content" ]] && return 0
    [[ "$content" == "index.php" ]] && grep -qi 'websupport' "$path/index.php" && return 0
    fail "$1 contains files that did not come from this deployment, move them away first"
}

link_web_root() {
    local path="$SITE/$1" target="$2"
    if [[ -d "$path" && ! -L "$path" ]]; then
        mv "$path" "$APP/replaced/$(basename "$path")-$(date +%Y%m%d%H%M%S)"
    fi
    if [[ "$(readlink "$path" || true)" != "$target" ]]; then
        ln -sfn "$target" "$path"
        log "web root $1 -> $target"
    fi
}

switch_to() {
    ln -sfn "releases/$1" "$APP/current.new"
    mv -T "$APP/current.new" "$APP/current"
    log "current release: $1"
}

backup_database() {
    local options file
    file="$APP/backups/$(date +%Y%m%d-%H%M%S).sql.gz"
    options=$(mysql_options)
    if ! mysqldump --defaults-extra-file="$options" --single-transaction --no-tablespaces "$(env_value DB_DATABASE)" | gzip > "$file"; then
        rm -f "$options" "$file"
        fail "database backup failed, nothing was changed"
    fi
    rm -f "$options"
    log "database backup: $(basename "$file")"
    find "$APP/backups" -name '*.sql.gz' | sort -r | tail -n +$((KEEP_BACKUPS + 1)) | xargs -r rm -f
}

install_cron() {
    local line="* * * * * cd $APP/current && $PHP artisan schedule:run > /dev/null 2>&1"
    [[ "${SKIP_CRON:-}" == "1" ]] && return 0
    if ! grep -qF "$line" <<< "$(crontab -l 2> /dev/null || true)"; then
        { crontab -l 2> /dev/null || true; echo "$line"; } | crontab -
        log "cron entry installed"
    fi
}

NEW_RELEASE=""
discard_new_release() {
    local status=$?
    if [[ $status -ne 0 && -n "$NEW_RELEASE" && "$(readlink "$APP/current" || true)" != "releases/$NEW_RELEASE" ]]; then
        rm -rf "$APP/releases/$NEW_RELEASE"
        log "release $NEW_RELEASE was not activated and has been removed"
    fi
    rm -f "$APP/incoming/"*
}

deploy() {
    local release="$1" archive="$APP/incoming/$1.tar.gz" dir="$APP/releases/$1"
    [[ "$release" =~ ^[0-9]{14}-[0-9a-f]{12}$ ]] || fail "invalid release name"
    [[ -f "$archive" ]] || fail "package was not uploaded"
    [[ ! -e "$dir" ]] || fail "release $release already exists"

    check_web_root web
    check_web_root sub/admin
    install_env
    check_database

    NEW_RELEASE="$release"
    mkdir "$dir"
    (umask 022 && tar -xzf "$archive" -C "$dir" --no-same-owner)
    chmod 755 "$dir"
    rm -rf "$dir/storage" "$dir/public/storage" "$dir/.env"
    ln -s ../../shared/storage "$dir/storage"
    ln -s ../../shared/.env "$dir/.env"
    ln -s ../storage/app/public "$dir/public/storage"

    # PHP serves the old release for up to 2 minutes after the switch (path cache), so its assets must stay available.
    if [[ -d "$APP/current/public/build/assets" ]]; then
        find "$APP/current/public/build/assets" -type f -mtime -30 -exec cp -pn -t "$dir/public/build/assets" {} +
    fi

    cd "$dir"
    backup_database
    "$PHP" artisan migrate --force --no-interaction
    if [[ ! -f "$APP/shared/.content-seeded" ]]; then
        (umask 022 && "$PHP" artisan db:seed --class=ContentSeeder --force --no-interaction)
        touch "$APP/shared/.content-seeded"
    fi
    "$PHP" artisan optimize --no-interaction

    switch_to "$release"
    link_web_root web app/current/public
    link_web_root sub/admin ../app/current/public
    install_cron
}

confirm() {
    [[ "$(readlink "$APP/current")" == "releases/$1" ]] || fail "$1 is not the current release"
    touch "$APP/releases/$1/.healthy"
    find "$APP/releases" -mindepth 1 -maxdepth 1 -type d -printf '%f\n' | sort -r | tail -n +$((KEEP_RELEASES + 1)) \
        | while read -r old; do [[ "$old" == "$1" ]] || rm -rf "${APP:?}/releases/$old"; done
    find "$APP/shared/storage/framework/views" -type f -mtime +30 -delete
    log "release $1 confirmed"
}

rollback() {
    local current previous=""
    current=$(basename "$(readlink "$APP/current")")
    while read -r name; do
        if [[ "$name" < "$current" && -f "$APP/releases/$name/.healthy" ]]; then previous="$name"; break; fi
    done < <(find "$APP/releases" -mindepth 1 -maxdepth 1 -type d -printf '%f\n' | sort -r)
    [[ -n "$previous" ]] || fail "there is no earlier healthy release to return to"
    cd "$APP/releases/$previous"
    "$PHP" artisan optimize --no-interaction
    switch_to "$previous"
    rm -f "$APP/releases/$current/.healthy"
    log "rolled back; database migrations are NOT reverted"
    echo "release=$previous"
}

check() {
    log "PHP $("$PHP" -r 'echo PHP_VERSION;')"
    check_web_root web
    check_web_root sub/admin
    log "web roots can be used"
    install_env
    check_database
    log "current release: $(readlink "$APP/current" || echo none)"
}

setup
exec 9> "$APP/.lock"
flock -n 9 || fail "another deployment is running"
trap discard_new_release EXIT

case "${1:-}" in
    setup) log "directories are ready" ;;
    check) check ;;
    deploy) deploy "${2:?release}" ;;
    confirm) confirm "${2:?release}" ;;
    rollback) rollback ;;
    *) fail "unknown command" ;;
esac
