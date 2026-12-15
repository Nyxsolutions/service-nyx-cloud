#!/usr/bin/env bash

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SOURCE_DIR="$ROOT_DIR/src"
DEFAULT_APP_DIR="$(cd "$ROOT_DIR/.." && pwd)/app"
APP_DIR="${DEPLOY_APP_DIR:-$DEFAULT_APP_DIR}"
BRANCH="${DEPLOY_BRANCH:-main}"
REMOTE="${DEPLOY_REMOTE:-origin}"
NODE_VERSION="${DEPLOY_NODE_VERSION:-22}"
GIT_SSH_KEY="${DEPLOY_GIT_SSH_KEY:-$HOME/.ssh/github-service-nyx-cloud}"
RUN_COMPOSER_INSTALL="${DEPLOY_RUN_COMPOSER_INSTALL:-1}"
RUN_NPM_BUILD="${DEPLOY_RUN_NPM_BUILD:-1}"

fail() {
    printf 'ERRORE: %s\n' "$1" >&2
    exit 1
}

[[ -d "$SOURCE_DIR" ]] || fail "Cartella sorgente non trovata: $SOURCE_DIR"
[[ -d "$APP_DIR" ]] || fail "Cartella live non trovata: $APP_DIR. Preparala prima del primo deploy."
APP_DIR="$(cd "$APP_DIR" && pwd)"
[[ "$APP_DIR" != "$ROOT_DIR" && "$APP_DIR" != / ]] || fail "Percorso live non sicuro: $APP_DIR"
[[ -f "$APP_DIR/artisan" ]] || fail "Non trovo artisan in $APP_DIR: interrompo per evitare di sincronizzare la cartella sbagliata."
[[ -f "$APP_DIR/.env" ]] || fail "Manca $APP_DIR/.env. Configura prima l'ambiente di produzione."
grep -Eq '^APP_ENV=(production|"production")$' "$APP_DIR/.env" || fail "Imposta APP_ENV=production nel .env live."
grep -Eq '^INTERNAL_PASSWORD_HASH=.+$' "$APP_DIR/.env" || fail "Configura INTERNAL_PASSWORD_HASH prima del deploy."
grep -Eq '^SESSION_DRIVER=file$' "$APP_DIR/.env" || fail "Imposta SESSION_DRIVER=file per evitare sessioni nel database."
ALLOWED_IPS="$(sed -n 's/^APP_ALLOWED_IPS=//p' "$APP_DIR/.env" | tail -n 1 | tr -d '[:space:]"')"
case "$ALLOWED_IPS" in
    '79.11.246.125,85.122.226.42'|'85.122.226.42,79.11.246.125') ;;
    *) fail "APP_ALLOWED_IPS deve contenere esclusivamente 79.11.246.125 e 85.122.226.42." ;;
esac

for command in git rsync php composer; do
    command -v "$command" >/dev/null 2>&1 || fail "Comando richiesto non trovato: $command"
done
if [[ "$RUN_NPM_BUILD" == "1" ]]; then
    command -v npm >/dev/null 2>&1 || fail "npm non trovato."
fi

cd "$ROOT_DIR"
[[ -d "$ROOT_DIR/.git" ]] || fail "Questa cartella non è un repository Git."
[[ -n "$(git remote get-url "$REMOTE" 2>/dev/null || true)" ]] || fail "Remote Git non configurato: $REMOTE"
[[ -z "$(git status --porcelain)" ]] || fail "Il repository VPS contiene modifiche locali: controllale prima del deploy."

if [[ -f "$GIT_SSH_KEY" ]]; then
    export GIT_SSH_COMMAND="ssh -i $GIT_SSH_KEY -o IdentitiesOnly=yes"
    echo "==> Uso chiave SSH deploy: $GIT_SSH_KEY"
fi

echo "==> Repository: $ROOT_DIR"
echo "==> Codice live: $APP_DIR"
echo "==> Dominio atteso: service.nyx.cloud"
echo "==> Branch: $BRANCH"
echo "==> Aggiorno il repository"
git fetch "$REMOTE" --prune
git checkout "$BRANCH"
git pull --ff-only "$REMOTE" "$BRANCH"

echo "==> Sincronizzo il codice (ambiente, storage, cache e database SQLite sono esclusi)"
rsync -a --delete \
    --exclude='.env*' \
    --exclude='storage/' \
    --exclude='bootstrap/cache/' \
    --exclude='vendor/' \
    --exclude='node_modules/' \
    --exclude='public/build/' \
    --exclude='/database/*.sqlite' \
    --exclude='/database/*.sqlite-*' \
    --exclude='/database/*.db' \
    "$SOURCE_DIR/" "$APP_DIR/"

cd "$APP_DIR"
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache || true

if [[ "$RUN_COMPOSER_INSTALL" == "1" ]]; then
    echo "==> Composer install"
    composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
fi

if [[ "$RUN_NPM_BUILD" == "1" ]]; then
    if [[ -d "$HOME/.nodenv" ]]; then
        NODE_BIN_DIR="$HOME/.nodenv/versions/$NODE_VERSION/bin"
        [[ -x "$NODE_BIN_DIR/node" && -x "$NODE_BIN_DIR/npm" ]] || fail "Node $NODE_VERSION non trovato in $NODE_BIN_DIR."
        export PATH="$NODE_BIN_DIR:$PATH"
    fi
    echo "==> Node $(node -v) · build frontend"
    npm ci
    npm run build
fi

echo "==> Puliscono solo cache su filesystem (nessun comando di cache DB)"
php artisan config:clear
php artisan route:clear
php artisan event:clear
php artisan view:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "==> Deploy codice completato. Database e dati non sono stati modificati."
