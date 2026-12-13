#!/usr/bin/env python3
"""Builds an UPGRADE package: the files of a manual-install zip plus an UPGRADE.txt with the steps.
Usage: python3 -I build/make-upgrade-zip.py <main|hyva> <source.zip> <target.zip> <version>
Reproducible: entries keep the time stamps of the source zip, UPGRADE.txt gets the same fixed time stamp and mode."""
import sys
import zipfile

kind, src, dst, version = sys.argv[1:5]

MAIN = (
    "Free Shipping Progress Bar %s - UPGRADE package (for stores that already have the module)\n\n"
    "Easiest: Stores > Configuration > Sales > Free Shipping Progress Bar > Updates > Check for updates > Upgrade now (one click).\n"
    "By hand (when there is no button): put the store in maintenance mode, replace the folder app/code/GetDropFlow/FreeShippingBar with this FreeShippingBar folder\n"
    "(overwrite, do not keep the old folder next to it), then run: php bin/magento setup:upgrade, setup:di:compile, setup:static-content:deploy -f, cache:flush, maintenance:disable.\n"
    "Your settings and your authorization are kept. New install? Use the -direct.zip package instead.\n"
    "Hyva theme? The one-click upgrade does NOT update the Hyva compatibility module: also install the matching -hyva-%s-upgrade.zip (see its UPGRADE.txt).\n"
)
HYVA = (
    "Free Shipping Progress Bar - Hyva compatibility module %s - UPGRADE package (for stores that already have the Hyva module)\n\n"
    "The one-click upgrade of the main module does NOT update this module. Update it by hand every time you update the main module:\n"
    "1. Put the store in maintenance mode.\n"
    "2. Replace the folder app/code/GetDropFlow/FreeShippingBarHyva with this FreeShippingBarHyva folder (overwrite, do not keep the old folder next to it).\n"
    "3. Run: php bin/magento setup:upgrade, setup:di:compile, setup:static-content:deploy -f, cache:flush, then maintenance:disable.\n"
    "Your settings and your authorization live in the main module and are kept. New install? Use the -hyva-%s-direct.zip package instead.\n"
)
text = (MAIN if kind == 'main' else HYVA) % (version, version)
top = 'FreeShippingBar' if kind == 'main' else 'FreeShippingBarHyva'

with zipfile.ZipFile(src) as zin, zipfile.ZipFile(dst, 'w', zipfile.ZIP_DEFLATED) as zout:
    stamp = None
    for item in zin.infolist():
        stamp = item.date_time
        zout.writestr(item, zin.read(item.filename), compress_type=zipfile.ZIP_DEFLATED)
    info = zipfile.ZipInfo(top + '/UPGRADE.txt', date_time=stamp or (2026, 1, 1, 0, 0, 0))
    info.compress_type = zipfile.ZIP_DEFLATED
    info.external_attr = 0o644 << 16
    info.create_system = 3
    zout.writestr(info, text)
