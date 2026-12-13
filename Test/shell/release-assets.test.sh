#!/usr/bin/env bash
# Smoke test of build/release-assets.sh (T5): file names, Hyva upgrade package, SHA256SUMS, one version, reproducible bytes.
# Needs bash, php, python3, zip, unzip-capable python. Does not sign (no key) and touches only dist/.
set -euo pipefail
cd "$(dirname "$0")/../.."
VERSION=$(php -r 'echo json_decode(file_get_contents("composer.json"))->version;')
OUT="dist/release-${VERSION}"
P="getdropflow-module-free-shipping-bar"
fail() { echo "FAIL: $*" >&2; exit 1; }

build() { FSB_SIGNING_KEY= ./build/release-assets.sh >/dev/null 2>&1; }
build
cp -r "$OUT" "dist/.check-first"
trap 'rm -rf dist/.check-first' EXIT

for f in "free-shipping-bar-direct.zip" "$P-$VERSION-direct.zip" "$P-$VERSION-upgrade.zip" \
         "$P-hyva-$VERSION-direct.zip" "$P-hyva-$VERSION-upgrade.zip" SHA256SUMS.txt RELEASE-NOTES.md; do
    [ -s "$OUT/$f" ] || fail "missing $OUT/$f"
done
(cd "$OUT" && sha256sum -c SHA256SUMS.txt >/dev/null) || fail "SHA256SUMS.txt does not match"
[ "$(wc -l < "$OUT/SHA256SUMS.txt")" -eq 5 ] || fail "SHA256SUMS.txt must list the 5 zips"
grep -q "$P-hyva-$VERSION-upgrade.zip" "$OUT/RELEASE-NOTES.md" || fail "release notes do not name the Hyva upgrade package"

python3 -I - "$OUT" "$VERSION" "$P" <<'PY'
import json, sys, zipfile
out, version, p = sys.argv[1:4]
def names(z): return zipfile.ZipFile(out + '/' + z).namelist()
direct, upgrade = names(f'{p}-hyva-{version}-direct.zip'), names(f'{p}-hyva-{version}-upgrade.zip')
assert direct == sorted(direct), 'entries must be sorted'
assert upgrade == direct + ['FreeShippingBarHyva/UPGRADE.txt'], 'upgrade = same files + UPGRADE.txt'
assert all(n.startswith('FreeShippingBarHyva/') for n in direct)
for must in ('composer.json', 'registration.php', 'LICENSE', 'etc/module.xml', 'ViewModel/InitialState.php'):
    assert 'FreeShippingBarHyva/' + must in direct, must
comp = json.loads(zipfile.ZipFile(f'{out}/{p}-hyva-{version}-direct.zip').read('FreeShippingBarHyva/composer.json'))
assert comp['version'] == version, 'Hyva package version must equal composer.json'
assert b'FreeShippingBarHyva' in zipfile.ZipFile(f'{out}/{p}-hyva-{version}-upgrade.zip').read('FreeShippingBarHyva/UPGRADE.txt')
main_up = zipfile.ZipFile(f'{out}/{p}-{version}-upgrade.zip').namelist()
assert main_up[-1] == 'FreeShippingBar/UPGRADE.txt'
PY

build
for f in "$OUT"/*.zip; do
    cmp -s "$f" "dist/.check-first/$(basename "$f")" || fail "$(basename "$f") differs between two builds"
done
echo "release-assets: all checks passed"
