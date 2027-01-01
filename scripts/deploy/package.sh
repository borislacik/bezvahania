#!/usr/bin/env bash
# Builds the production package from the committed files, in the project's Docker image.
#   package.sh <output.tar.gz>     The release name is stored inside as ./RELEASE.
set -euo pipefail
cd "$(dirname "$0")/../.."

output="$PWD/${1:?output file}"
sha=$(git rev-parse HEAD)

git archive --format=tar HEAD | docker run --rm -i -v /var/www/html bezvahania-app bash -euo pipefail -c '
    tar -xf - -C /var/www/html
    {
        composer install --no-dev --optimize-autoloader --no-interaction --no-progress --prefer-dist
        npm ci --no-fund --no-audit
        npm run build
    } >&2 < /dev/null
    rm -rf node_modules tests docs docker design deploy scripts .github .githooks .claude .ai storage bootstrap/cache/*.php \
        .env .env.example .mcp.json compose.yaml phpunit.xml phpstan.neon phpstan-baseline.neon package.json package-lock.json \
        vite.config.js boost.json CLAUDE.md AGENTS.md
    # Manuals of libraries contain attack examples that malware scanners may report. Licences must stay.
    find vendor -type d \( -name docs -o -name tests -o -name .github \) -prune -exec rm -rf {} +
    find vendor -type f -iname "*.md" ! -iname "licen[sc]e*" ! -iname "copying*" -delete
    ! grep -rqI "alert(.HACKED" . || { echo "The package contains an attack example." >&2; exit 1; }
    echo "$(date +%Y%m%d%H%M%S)-'"${sha:0:12}"'" > RELEASE
    test -f public/build/manifest.json
    tar -czf - .
' > "$output"
echo "Package: $(du -h "$output" | cut -f1)"
