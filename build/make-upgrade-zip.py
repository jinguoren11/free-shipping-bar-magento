#!/usr/bin/env python3
"""Builds an UPGRADE package: the files of a manual-install zip plus an UPGRADE.txt with the steps.
Usage: python3 -I build/make-upgrade-zip.py <main|hyva> <source.zip> <target.zip> <version>
Reproducible: entries keep the time stamps of the source zip, UPGRADE.txt gets the same fixed time stamp and mode; written with the zip program (like package.sh) so no zlib difference changes the bytes."""
import calendar
import os
import shutil
import subprocess
import sys
import tempfile
import zipfile

kind, src, dst, version = sys.argv[1:5]

MAIN = (
    "Free Shipping Progress Bar %s - UPGRADE package (for stores that already have the module)\n\n"
    "Easiest: Stores > Configuration > Sales > Free Shipping Progress Bar > Updates > Check for updates > Upgrade now (one click).\n"
    "By hand (when there is no button): put the store in maintenance mode, replace the folder app/code/GetDropFlow/FreeShippingBar with this FreeShippingBar folder\n"
    "(overwrite, do not keep the old folder next to it), then delete the old static files of the module (rm -rf pub/static/*/*/*/*/GetDropFlow_FreeShippingBar var/view_preprocessed/pub/static/*/*/*/*/GetDropFlow_FreeShippingBar; static-content:deploy -f does not replace older files with the same name), then run: php bin/magento setup:upgrade, setup:di:compile, setup:static-content:deploy -f, cache:flush, maintenance:disable.\n"
    "Upgrading from 1.1.0 (one click or by hand)? If the settings card looks wrong afterwards, redeploy the static files: php bin/magento setup:static-content:deploy -f && php bin/magento cache:flush\n"
    "Your settings and your authorization are kept. New install? Use the -direct.zip package instead.\n"
    "Hyva theme? The one-click upgrade does NOT update the Hyva compatibility module: also install the matching -hyva-%s-upgrade.zip (see its UPGRADE.txt).\n"
)
HYVA = (
    "Free Shipping Progress Bar - Hyva compatibility module %s - UPGRADE package (for stores that already have the Hyva module)\n\n"
    "The one-click upgrade of the main module does NOT update this module. Update it by hand every time you update the main module:\n"
    "1. Put the store in maintenance mode.\n"
    "2. Replace the folder app/code/GetDropFlow/FreeShippingBarHyva with this FreeShippingBarHyva folder (overwrite, do not keep the old folder next to it).\n"
    "3. Delete the old static files of this module (static-content:deploy -f does not replace older files with the same name): rm -rf pub/static/*/*/*/*/GetDropFlow_FreeShippingBarHyva var/view_preprocessed/pub/static/*/*/*/*/GetDropFlow_FreeShippingBarHyva\n"
    "4. Run: php bin/magento setup:upgrade, setup:di:compile, setup:static-content:deploy -f, cache:flush, then maintenance:disable.\n"
    "Your settings and your authorization live in the main module and are kept. New install? Use the -hyva-%s-direct.zip package instead.\n"
)
text = (MAIN if kind == 'main' else HYVA) % (version, version)
top = 'FreeShippingBar' if kind == 'main' else 'FreeShippingBarHyva'

# The zip is written by the same "zip" program as the manual-install package (not by Python's zlib), so the bytes do
# not depend on the zlib build of the machine (web/992: the same sources gave different upgrade-package hashes on
# two machines while the -direct packages were identical).
with zipfile.ZipFile(src) as zin:
    names = [i.filename for i in zin.infolist()]
    stamp = zin.infolist()[-1].date_time
    work = tempfile.mkdtemp(prefix='fsb-upgrade-')
    try:
        epoch = calendar.timegm(stamp + (0, 0, 0))
        for item in zin.infolist():
            target = os.path.join(work, item.filename)
            os.makedirs(os.path.dirname(target), exist_ok=True)
            with open(target, 'wb') as out:
                out.write(zin.read(item.filename))
            os.chmod(target, 0o644)
        names.append(top + '/UPGRADE.txt')
        with open(os.path.join(work, top, 'UPGRADE.txt'), 'w', encoding='utf-8', newline='') as out:
            out.write(text)
        os.chmod(os.path.join(work, top, 'UPGRADE.txt'), 0o644)
        for root, dirs, files in os.walk(work):
            for name in dirs + files:
                os.utime(os.path.join(root, name), (epoch, epoch))
        if os.path.exists(dst):
            os.remove(dst)
        env = dict(os.environ, TZ='UTC')
        subprocess.run(['zip', '-X', '-q', '-@', os.path.abspath(dst)], input='\n'.join(names) + '\n',
                       text=True, cwd=work, env=env, check=True)
    finally:
        shutil.rmtree(work, ignore_errors=True)
