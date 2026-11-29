#!/usr/bin/env bash
# Fork Panel Core release packaging. Does not install services or publish assets.
set -euo pipefail
cd "$(dirname "$0")/.."
version=$(cat VERSION)
tag="v${version}"
if [[ ! "$version" =~ ^[0-9]+\.[0-9]+\.[0-9]+(-[A-Za-z0-9.-]+)?$ ]]; then
    echo 'Invalid VERSION' >&2
    exit 1
fi
if [[ -n "$(git status --porcelain)" ]]; then
    echo 'Commit the exact source before packaging a release.' >&2
    exit 1
fi
for tool in make git tar zip sha256sum python3; do
    command -v "$tool" >/dev/null || { echo "Missing $tool" >&2; exit 1; }
done
python3 tools/check-fork.py
python3 -m unittest discover -s tests/fork -p 'test_*.py'
bash tools/ci/verify-lb-archive.sh
make new
make main
make lb LAST_TAG="$(git rev-parse HEAD)"
cp install LICENSE NOTICE UPSTREAM.json VERSION dist/
cp docs/INSTALL.md dist/INSTALL.md
git archive --format=tar.gz --prefix="fork-panel-core-${version}/" \
    --output="dist/fork-panel-core-${version}-source.tar.gz" HEAD
(
    cd dist
    sha256sum XC_VM.zip xc_vm.tar.gz loadbalancer.tar.gz install INSTALL.md \
        LICENSE NOTICE UPSTREAM.json VERSION hashes.md5 "fork-panel-core-${version}-source.tar.gz" > SHA256SUMS
    sha256sum -c SHA256SUMS
)
echo "Release ${tag} packaged from $(git rev-parse HEAD); no release has been published by this script."
