#!/usr/bin/env bash
# Gate de publicação, chamado por .githooks/pre-push:
#   exec bash scripts/pre-push.sh "$@"
# Push só de tag não roda nada. Push de branch roda .env, ci:check, auditoria de dependências.
set -euo pipefail

cd "$(dirname "$0")/.."
COMPOSER="${COMPOSER_BIN:-$(command -v composer || echo "$HOME/.config/herd/bin/composer.bat")}"

branch_push=false
tip=""
while read -r local_ref local_sha _ _; do
    case "$local_ref" in refs/heads/*) branch_push=true; tip="$local_sha" ;; esac
done
[ "$branch_push" = true ] || exit 0

fail() { echo ""; echo "$1 Push cancelado."; exit 1; }

echo "1/3 .env versionado"
if git ls-files -- '.env*' '**/.env*' ':!:.env.example' | grep -q .; then
    fail "Arquivo .env versionado (só .env.example é permitido)."
fi

echo "2/3 lint, PHPStan e testes PHP"
"$COMPOSER" ci:check || fail "ci:check falhou."

echo "3/3 auditoria de dependências"
"$COMPOSER" validate --strict || fail "composer.json inválido."
"$COMPOSER" audit --locked || fail "composer audit encontrou vulnerabilidade."
node scripts/npm-audit.mjs || fail "npm audit encontrou vulnerabilidade fora da lista de aceitos (scripts/npm-audit.mjs)."

echo "Gate local aprovado."
