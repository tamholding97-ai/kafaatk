#!/usr/bin/env bash
#
# Build the web bundle locally and ship it to app.kafaatk.com.
#
# Local build on purpose - see the note in the Dockerfile.
set -euo pipefail

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
APP="$REPO_ROOT/web-app"
HOST="${DEPLOY_HOST:-deploy@147.93.56.103}"
KEY="${DEPLOY_KEY:-$HOME/.ssh/tawseel/deploy_ed25519}"
REMOTE="/srv/kafaat-spa"

echo "==> flutter analyze"
(cd "$APP" && flutter analyze)

echo "==> flutter test"
(cd "$APP" && flutter test)

echo "==> flutter build web"
cd "$APP"
flutter build web \
  --release \
  --base-href / \
  --no-web-resources-cdn \
  --no-source-maps

# Stamp the commit so a deployed bundle can always be traced back. The artifact
# is not reproducible from the VPS alone; this is the mitigation.
printf '{"sha":"%s","built":"%s"}\n' \
  "$(git -C "$REPO_ROOT" rev-parse HEAD)" \
  "$(date -u +%FT%TZ)" > build/web/build-info.json

echo "==> rsync bundle"
rsync -az --delete -e "ssh -i $KEY" build/web/ "$HOST:$REMOTE/build/web/"

echo "==> rsync stack files"
rsync -az -e "ssh -i $KEY" \
  "$REPO_ROOT/deploy/kafaat-spa/Dockerfile" \
  "$REPO_ROOT/deploy/kafaat-spa/nginx.conf" \
  "$REPO_ROOT/deploy/kafaat-spa/docker-compose.yml" \
  "$HOST:$REMOTE/"

echo "==> build and start"
ssh -i "$KEY" "$HOST" "cd $REMOTE && docker compose build && docker compose up -d"

echo "==> verify"
sleep 3
curl -sI https://app.kafaatk.com/ | head -1
curl -s https://app.kafaatk.com/build-info.json || true
echo
echo "CanvasKit must be self-hosted (expect 0):"
curl -s https://app.kafaatk.com/flutter_bootstrap.js | grep -c gstatic || true
