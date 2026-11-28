#!/usr/bin/env bash
#
# Stages the installable release bundles. Called by .github/workflows/release.yml
# (and usable manually after building web/dist, vendor and the gateway binary).
#
#   scripts/stage-release.sh <version>        # e.g. 0.25.0-motor-xuione
#
# Produces in dist/out/:
#   fork-panel-core-<v>-linux-amd64.tar.gz    full bundle (vendor + gateway + web)
#   fork-panel-core-<v>-source.tar.gz         source + web + scripts (no vendor/binary)
#   fork-panel-core-<v>-web-dist.tar.gz       built web assets only
#   data-plane-gateway-linux-amd64            raw gateway binary
#   SHA256SUMS
#
# On failure the exact command is reported to $GITHUB_STEP_SUMMARY when set.
set -euo pipefail

VERSION="${1:-}"
if [ -z "$VERSION" ]; then
  echo "usage: scripts/stage-release.sh <version>" >&2
  exit 2
fi

report() {
  if [ -n "${GITHUB_STEP_SUMMARY:-}" ]; then
    printf '### Stage-release failed\n\n- line: %s\n- command: `%s`\n' "${1}" "${2}" >> "$GITHUB_STEP_SUMMARY"
  fi
}

trap 'report "$LINENO" "$BASH_COMMAND"' ERR

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$REPO_ROOT"

BASE="dist/release/fork-panel-core-$VERSION"
SRC="$BASE-source"
FULL="$BASE-linux-amd64"
mkdir -p dist/release dist/out

# ---- source staging -------------------------------------------------------
rsync -a \
  --exclude '.env' --exclude '.env.local' --exclude 'var/' --exclude '.phpunit.cache/' \
  control-plane/ "$SRC/control-plane/"
rsync -a web/dist/ "$SRC/web-dist/"
rsync -a --exclude 'bin/' --exclude 'gateway' data-plane/ "$SRC/data-plane/"
rsync -a deploy/ "$SRC/deploy/"
rsync -a scripts/ "$SRC/scripts/"
cp README.md LICENSE compose.yaml .env.example api/openapi.yaml "$SRC/"
cp docs/upgrade.md "$SRC/UPGRADE.md"
echo "$VERSION" > "$SRC/VERSION"

# ---- full bundle ----------------------------------------------------------
cp -a "$SRC" "$FULL"
rsync -a control-plane/vendor/ "$FULL/control-plane/vendor/"
install -m 0755 data-plane/gateway "$FULL/data-plane/gateway"

# ---- pack -----------------------------------------------------------------
tar -czf "dist/out/fork-panel-core-$VERSION-linux-amd64.tar.gz" \
  -C dist/release "fork-panel-core-$VERSION-linux-amd64"
tar -czf "dist/out/fork-panel-core-$VERSION-source.tar.gz" \
  -C dist/release "fork-panel-core-$VERSION-source"
tar -czf "dist/out/fork-panel-core-$VERSION-web-dist.tar.gz" \
  -C "$SRC" web-dist
cp data-plane/gateway "dist/out/data-plane-gateway-linux-amd64"

(
  cd dist/out
  sha256sum "fork-panel-core-$VERSION-linux-amd64.tar.gz" \
            "fork-panel-core-$VERSION-source.tar.gz" \
            "fork-panel-core-$VERSION-web-dist.tar.gz" \
            data-plane-gateway-linux-amd64 > SHA256SUMS
)

echo "staged: dist/out/fork-panel-core-$VERSION-*"
