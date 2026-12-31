# Upgrading the download edition (GitHub)

(Separate from the Marketplace user guide on purpose: the Marketplace edition contains no upgrade code and its documents do not mention it.)

If you installed the module from the GitHub download (folder `app/code/GetDropFlow/FreeShippingBar`), the settings page has an **Updates** card at the top (Stores > Configuration > Sales > Free Shipping Progress Bar).
1. Press **Check for updates**. This is the only moment the module contacts the internet: it reads the public release information on GitHub (a plain request that sends nothing about your shop). The result is remembered for 6 hours; you can check again after 10 minutes.
2. If a newer version exists you see what is new. Press **Upgrade now (one click)** and confirm.
3. Keep the page open. The card shows the steps (in the language of your admin): download and check the file (size, checksum and the author's signature), back up the current version, put the shop into maintenance mode for a few minutes, install, check the result, leave maintenance mode.
4. If anything fails, your previous version is put back automatically and the card says so. If even that fails the shop stays in maintenance mode and the card shows the restore steps (rename the folder `var/getdropflow_fsb_upgrade/previous-FreeShippingBar` back to `app/code/GetDropFlow/FreeShippingBar`, then `bin/magento setup:upgrade`, `setup:di:compile`, `setup:static-content:deploy -f`, `cache:flush`, `maintenance:disable`).
   - If the card says "the shop is in maintenance mode" (the server answered 503 and your admin IP is not exempt), this is also normal: wait a few minutes or exempt your IP (`bin/magento maintenance:status`).
   - While the shop is in maintenance mode (a few minutes) the admin cannot answer, so the card shows "the shop is in maintenance mode ... it will continue by itself" and waits; this is normal.
   - If the card says the upgrade stopped "before anything on your shop was changed" (for example a damaged download, a wrong checksum, no disk space), your shop was never touched and nothing was rebuilt. The card names the reason.
   - If the process does not start within 30 seconds, the card says so and nothing is changed. Typical cause: the server does not allow background commands, or has no PHP program with the same version as the website.
5. **If an upgrade was killed half way** (power cut, server restart, process killed) the shop can stay in maintenance mode and the admin is then unreachable. The module puts the old version back by itself: every minute Magento's cron looks for a dead upgrade (its process is gone), restores the old files, leaves maintenance mode and removes the leftovers (`var/getdropflow_fsb_upgrade/new`, `package.zip`). You can do the same at once on the server:
   ```
   php bin/magento getdropflow:fsb:upgrade --recover
   ```
   It also retries after "the restore did not finish". Use the same PHP version as your website (for example `php8.3 bin/magento ...`). If the shop was already in maintenance mode before you started, it stays so.
6. If the card says one-click upgrade is not possible on your server (for example: installed with Composer, folder not writable, commands not allowed), it tells you why. Then upgrade by hand: download the new `free-shipping-bar-direct.zip`, replace the folder, **delete the module's old static files** (`rm -rf pub/static/*/*/*/*/GetDropFlow_FreeShippingBar var/view_preprocessed/pub/static/*/*/*/*/GetDropFlow_FreeShippingBar`; `setup:static-content:deploy -f` does not replace older files with the same name, so without this step the admin and the storefront keep using the old JS/CSS), and run the same commands as above. When you deploy static files by hand, name every language used by your store views **and by your admin users** (for example `setup:static-content:deploy -f en_US es_ES zh_Hans_CN`); a language that is left out gives 404 errors for the module's scripts in that language. The one-click upgrade does this by itself (it also includes the admin users' languages). Your settings are kept.
7. Upgrading from 1.1.0 to 1.2.0 by one click? The 1.1.0 code runs that one upgrade, so it cannot clear old static files itself (1.2.0 uses new file names for the changed scripts, so this is harmless). If the cards on the settings page look wrong afterwards, redeploy the static files: `bin/magento setup:static-content:deploy -f && bin/magento cache:flush`. **Production mode, and an admin whose interface language is not en_US or a store language (for example es_ES or zh_Hans_CN):** the 1.1.0 code deploys only en_US and the store languages, so this admin's settings page cannot load the new card scripts (404) and shows a note instead of the cards; the module and the bar keep working. Run `bin/magento setup:static-content:deploy -f en_US <every store and admin language>` (for example `en_US es_ES zh_Hans_CN`) and `bin/magento cache:flush` once. This is needed only for this one jump; from 1.2.0 on the upgrade includes the admin languages by itself.
8. Upgrading to 1.2.2 by one click? That hop is run by the installed 1.2.1 engine. If afterwards the Updates, Authorization and Usage statistics cards are blank for an admin whose language is es_ES or zh_Hans_CN, run `bin/magento setup:static-content:deploy -f en_US es_ES zh_Hans_CN` and `bin/magento cache:flush` once. From 1.2.2 on, every one-click upgrade deploys the static files for all store, admin and plugin languages by itself.
The first installation is always by hand; one-click upgrade works from the next version on. The Hyvä compatibility module is upgraded by hand (replace its folder, delete `GetDropFlow_FreeShippingBarHyva` under `pub/static` and `var/view_preprocessed/pub/static` the same way, and run the same commands).


## Who may upgrade (permission)
The one-click upgrade replaces module code, so it has its own permission, separate from the settings page: **System > Permissions > User Roles > Role Resources > Free Shipping Progress Bar > "Upgrade Free Shipping Progress Bar (replaces module code)"**. Admins whose role lacks it do not see the **Updates** card or the **Upgrade now** button at all, and the upgrade endpoints answer "access denied". The authorization card (log in / disconnect) only needs the normal settings permission. After upgrading to a version with this permission, give it to the roles that should be able to upgrade (full administrators have it automatically).

## The two packages of every release (since 1.2.0)
- `getdropflow-module-free-shipping-bar-<version>-direct.zip`: manual-install package, for a new store (unpack into `app/code/GetDropFlow/`, run `bin/magento setup:upgrade`).
- `getdropflow-module-free-shipping-bar-<version>-upgrade.zip`: upgrade package, for a store that already has the module (same module files plus `UPGRADE.txt`). The **Upgrade now (one click)** button does this for you; by hand, replace the old folder with the new one and run the commands in step 6.
- `getdropflow-module-free-shipping-bar-hyva-<version>-direct.zip` and `...-hyva-<version>-upgrade.zip`: the same two packages for the Hyvä compatibility module (only for stores that use a Hyvä theme). When you upgrade the main module by hand, replace the Hyvä module folder too.
- `SHA256SUMS.txt` lists the checksum of every zip. Check your download before installing: `sha256sum -c SHA256SUMS.txt` (Windows: `certutil -hashfile <file> SHA256`).

## Uninstalling the download edition
If you installed from the zip (unzipped into `app/code/GetDropFlow/FreeShippingBar`, not with Composer), uninstall like this (tested on a real store):
```
bin/magento module:disable GetDropFlow_FreeShippingBar
bin/magento setup:upgrade
bin/magento setup:di:compile
rm -rf app/code/GetDropFlow/FreeShippingBar
bin/magento setup:di:compile
bin/magento setup:static-content:deploy -f en_US es_ES
bin/magento cache:flush
```
With the Hyvä compatibility module installed, first run `bin/magento module:disable GetDropFlow_FreeShippingBarHyva` and also delete `app/code/GetDropFlow/FreeShippingBarHyva`. **Production mode: the `setup:static-content:deploy -f` step is required.** Removing the module empties `pub/static`; if you skip the deploy and the final cache flush, the storefront **and** the admin answer with an error 500 ("Unable to retrieve deployment version of static files from the file system"). Replace `en_US es_ES` by every language used by your store views **and by your admin users** (an admin whose interface language is missing gets broken pages in that language). In developer mode the `setup:di:compile` and static deploy steps are not needed.

**What stays behind after uninstalling** (normal Magento behavior, harmless, used again if you reinstall):
- `app/etc/config.php` keeps the line `'GetDropFlow_FreeShippingBar' => 0,` (and `'GetDropFlow_FreeShippingBarHyva' => 0,` if you had the Hyvä module).
- The table `core_config_data` keeps about 16 rows whose `path` starts with `getdropflow_fsb/` (your saved settings).

To remove them completely (optional; make a backup of `app/etc/config.php` and a database dump first, then run `bin/magento cache:flush` afterwards): delete those `=> 0` lines from `app/etc/config.php`, and run `DELETE FROM core_config_data WHERE path LIKE 'getdropflow\_fsb/%';` in your database. Then your settings are gone for good.
