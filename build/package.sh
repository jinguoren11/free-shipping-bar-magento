#!/usr/bin/env bash
# Builds an upload/download zip from ONE source tree.
#   ./build/package.sh --channel=marketplace   Adobe Commerce Marketplace edition (no code that downloads code,
#                                               "More tools" panel off by default). Files at the zip root (Composer package).
#   ./build/package.sh --channel=direct        Edition for getdropflow.com / GitHub (one-click upgrade). Zip holds one folder
#   add --module=hyva to build the Hyva compatibility module (Compat/Hyva) instead of the main module.
#                                               "FreeShippingBar/" to unzip into app/code/GetDropFlow/. (default)
# Output: dist/getdropflow-module-free-shipping-bar-<version>-<channel>.zip
set -euo pipefail
cd "$(dirname "$0")/.."

CHANNEL=direct
MODULE=main
for arg in "$@"; do
    case "$arg" in
        --module=hyva) MODULE=hyva ;;
        --module=main) MODULE=main ;;
        --channel=marketplace) CHANNEL=marketplace ;;
        --channel=direct) CHANNEL=direct ;;
        *) echo "Unknown option: $arg" >&2; exit 2 ;;
    esac
done

# The ONE place the version is defined is the root composer.json. The Hyva package takes it from there at build time.
VERSION=$(php -r 'echo json_decode(file_get_contents("composer.json"))->version;')
if [ "$MODULE" = hyva ]; then
    HV=$(php -r '$j=json_decode(file_get_contents("Compat/Hyva/composer.json")); echo $j->version ?? "";')
    if [ -n "$HV" ] && [ "$HV" != "$VERSION" ]; then
        echo "ERROR: Compat/Hyva/composer.json says version $HV but composer.json says $VERSION. Define the version only in composer.json." >&2
        exit 1
    fi
    NAME=getdropflow-module-free-shipping-bar-hyva; TOP=FreeShippingBarHyva; SRC=Compat/Hyva
    FILES=(ViewModel etc view registration.php composer.json README.md)
else
    NAME=getdropflow-module-free-shipping-bar; TOP=FreeShippingBar; SRC=.
    FILES=(Block Console Controller Cron CustomerData Model Plugin etc view i18n registration.php composer.json LICENSE README.md)
fi
OUT="dist/${NAME}-${VERSION}-${CHANNEL}.zip"
STAGE="dist/stage-${MODULE}-${CHANNEL}"

rm -rf "$STAGE"; mkdir -p "$STAGE/$TOP"
for f in "${FILES[@]}"; do cp -R "$SRC/$f" "$STAGE/$TOP/"; done
if [ "$MODULE" = hyva ]; then
    cp LICENSE "$STAGE/$TOP/LICENSE"
    # stamp the single version into the packaged composer.json (key order kept, "version" goes after "type")
    php -r '$f=$argv[1]; $j=json_decode(file_get_contents($f), true, 512, JSON_THROW_ON_ERROR); $o=[];
        foreach ($j as $k=>$v) { if ($k==="version") { continue; } $o[$k]=$v; if ($k==="type") { $o["version"]=$argv[2]; } }
        file_put_contents($f, json_encode($o, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)."\n");' "$STAGE/$TOP/composer.json" "$VERSION"
fi
find "$STAGE" -name '.DS_Store' -delete
MOD="$STAGE/$TOP"

if [ "$CHANNEL" = marketplace ]; then
    # 0) promotion-free README for the Marketplace edition
    [ "$MODULE" = main ] && cp README.marketplace.md "$MOD/README.md"
    # 1) remove direct-only files and blocks
    rm -rf "$MOD/Model/Upgrade" "$MOD/Model/Authorization" "$MOD/Model/Announcements" "$MOD/Model/Usage" "$MOD/Model/Config/Backend" "$MOD/Plugin" "$MOD/Console" "$MOD/Controller" "$MOD/Cron"
    python3 -I - "$MOD" <<'PY'
import sys, re, pathlib
root = pathlib.Path(sys.argv[1])
pat = re.compile(r'[ \t]*<!--\s*CHANNEL:direct-begin\s*-->.*?<!--\s*CHANNEL:direct-end\s*-->[ \t]*\n?', re.S)
for p in list(root.rglob('*.xml')) + list(root.rglob('*.phtml')):
    t = p.read_text(encoding='utf-8')
    n = pat.sub('', t)
    if n != t:
        p.write_text(n, encoding='utf-8')
# direct-only PHP/JS/templates are listed here (none yet) and removed:
for rel in ['Block/Adminhtml/System/Config/UpgradeCard.php',
            'etc/di.xml',
            'etc/crontab.xml',
            'etc/adminhtml/routes.xml',
            'etc/adminhtml/di.xml',
            'Block/Adminhtml/System/Config/AuthorizeCard.php',
            'Block/Adminhtml/System/Config/AnnouncementsCard.php',
            'Block/Adminhtml/System/Config/UsageCard.php',
            'Block/Adminhtml/System/Config/PackagesCard.php',
            'view/adminhtml/web/js/usage-card.js',
            'view/adminhtml/web/js/authorize-card-v120.js',
            'Block/Adminhtml/System/Config/StarLink.php',
            'view/adminhtml/templates/upgrade-card.phtml',
            'view/adminhtml/web/js/upgrade-card-v120.js']:
    f = root / rel
    if f.exists():
        f.unlink()
PY
    # 2) edition settings
    if [ "$MODULE" = main ]; then
        sed -i "s#const CURRENT = 'direct'; // CHANNEL-VALUE#const CURRENT = 'marketplace'; // CHANNEL-VALUE#" "$MOD/Model/Channel.php"
        sed -i 's#<show_more_tools>1</show_more_tools>#<show_more_tools>0</show_more_tools>#' "$MOD/etc/config.xml"
    fi
    # 3) the Marketplace edition must not contain anything that downloads, unpacks or runs code
    if grep -rInE '(curl_|shell_exec|proc_open|popen|passthru|\bexec\s*\(|\bsystem\s*\(|ZipArchive|sodium_crypto_sign|api\.github\.com|releases/download|Model\\\\Upgrade|Upgrade\\\\|Authorization\\\\|Announcements\\\\|Usage\\\\)' \
        --include='*.php' --include='*.xml' --include='*.js' --include='*.phtml' --include='*.html' "$MOD"; then
        echo "ERROR: direct-only code found in the Marketplace edition (see above)." >&2
        exit 1
    fi
fi

# Marketplace technical review: no TODO / FIXME comments in the package.
if grep -rInE '(^|[^A-Za-z])(TODO|FIXME)([^A-Za-z]|$)' --include='*.php' --include='*.xml' --include='*.js' --include='*.html' \
    --include='*.phtml' --include='*.css' --include='*.less' --include='*.csv' --include='*.json' "$MOD"; then
    echo "ERROR: TODO/FIXME found (see above). Marketplace will reject the package." >&2
    exit 1
fi
while IFS= read -r f; do php -l "$f" >/dev/null; done < <(find "$MOD" -name '*.php')
php -r 'json_decode(file_get_contents($argv[1]), false, 512, JSON_THROW_ON_ERROR);' "$MOD/composer.json"

# Reproducible zip: same sources give the same bytes (fixed time stamps, fixed permissions, sorted entries, no extra fields).
find "$STAGE" -type d -exec chmod 755 {} +
find "$STAGE" -type f -exec chmod 644 {} +
find "$STAGE" -exec touch -h -d "@${FSB_ZIP_EPOCH:-1767225600}" {} +
mkdir -p dist && rm -f "$OUT"
if [ "$CHANNEL" = marketplace ]; then
    (cd "$MOD" && find . -type f | LC_ALL=C sort | TZ=UTC zip -X -q -@ "../../../$OUT")
else
    (cd "$STAGE" && find "$TOP" -type f | LC_ALL=C sort | TZ=UTC zip -X -q -@ "../../$OUT")
fi
rm -rf "$STAGE"
SIZE=$(wc -c < "$OUT")
echo "Built $OUT ($SIZE bytes; Marketplace limit is 30 MB) [channel=$CHANNEL]"
