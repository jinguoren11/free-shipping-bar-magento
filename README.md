# Free Shipping Progress Bar for Magento 2

Show customers how close they are to **free shipping** — in the mini cart, on the cart page and on product pages.

> "Add $12.50 more to get free shipping!" + a progress bar. Free, open source (MIT).

**More features: see [GetDropFlow](https://getdropflow.com) (getdropflow.com).**
If this module is useful to you, please give the repository a star ⭐ — it helps others find it.

## Features
- Reads the threshold from Magento's own **Free Shipping** method (Minimum Order Amount) — no need to enter it twice. Or override it in the module settings.
- Mini cart, cart page and product page, each can be switched off separately.
- Updates instantly when the cart changes, no page reload.
- Works with Full Page Cache and Varnish (data is loaded in the browser).
- Multi-currency and multi-store-view aware; texts are translated (English, Spanish, Chinese included) and can be overridden per store view.
- Next to the GetDropFlow core plugin: if its own shipping method is on and "I pay the shipping" is not Yes, the bar's "reached" text does not promise free shipping ("Shipping is calculated at checkout"). Nothing else changes.
- Read-only: never touches orders, payments, prices or shipping calculation. No tracking.
- Download edition: authorize the store once with a free GetDropFlow account (see below).

## Screenshots

| Cart page | Free shipping reached |
|---|---|
| ![Cart page with the progress bar](docs/images/fsb-01-cart-progress.png) | ![Free shipping reached](docs/images/fsb-02-cart-free-shipping-reached.png) |

| Mini cart | Product page |
|---|---|
| ![Mini cart](docs/images/fsb-03-minicart.png) | ![Product page](docs/images/fsb-04-product-page.png) |

| Mobile (cart) | Mobile (product page) |
|---|---|
| ![Mobile cart](docs/images/fsb-01-cart-progress-mobile.png) | ![Mobile product page](docs/images/fsb-04-product-page-mobile.png) |

Settings (Stores > Configuration > Sales > Free Shipping Progress Bar):

![Admin settings](docs/images/fsb-05-admin-settings.png)

## Download
- **Main download: the [Releases page of this repository](https://github.com/jinguoren11/free-shipping-bar-magento/releases)** — every version has a zip attached (`getdropflow-module-free-shipping-bar-<version>-direct.zip`). This edition has one-click upgrade.
- Adobe Commerce Marketplace edition: install with Composer (updates come from Adobe).

## Install (first time, manual)
1. Download the zip from Releases and unzip it into your Magento folder `app/code/GetDropFlow/` (you get `app/code/GetDropFlow/FreeShippingBar/`).
2. Run:
```
bin/magento module:enable GetDropFlow_FreeShippingBar
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy -f
bin/magento cache:flush
```

### Uninstalling (download edition, unzipped into `app/code`)
```
bin/magento module:disable GetDropFlow_FreeShippingBar
bin/magento setup:upgrade
bin/magento setup:di:compile
rm -rf app/code/GetDropFlow/FreeShippingBar
bin/magento setup:di:compile
bin/magento setup:static-content:deploy -f en_US es_ES
bin/magento cache:flush
```
**Production mode: the `setup:static-content:deploy -f` line is required** (replace `en_US es_ES` by the languages of all your store views and all your admin users), and so is the final `cache:flush`. Without them the storefront and the admin answer with error 500 ("Unable to retrieve deployment version of static files from the file system"), because removing the module empties `pub/static`. Developer mode does not need the `di:compile` and static deploy lines.

**What stays behind** (harmless; used again if you reinstall): the line `'GetDropFlow_FreeShippingBar' => 0,` in `app/etc/config.php`, and about 16 rows `getdropflow_fsb/*` in the table `core_config_data`. To remove them completely, back up first, delete the `=> 0` line(s) from `config.php` and run `DELETE FROM core_config_data WHERE path LIKE 'getdropflow\_fsb/%';`, then `bin/magento cache:flush`.

With the Hyvä module, also run `bin/magento module:disable GetDropFlow_FreeShippingBarHyva` first and delete its folder. Details: `docs/user-guide/UPGRADE-DOWNLOAD-EDITION.en.md`.

### Upgrading
- **Download edition**: Stores > Configuration > Sales > Free Shipping Progress Bar > press **Check for updates**, then one click. It backs up the old version, upgrades, and puts everything back automatically if anything goes wrong.
  It reads the public latest-release information of this GitHub repository (result cached), only when you press the button; it sends no store data. *(One-click upgrade is being finished; until it is released, upgrade by repeating the manual install with the new zip.)*
  **Upgrading from 1.1.0 to 1.2.0 in production mode:** the 1.1.0 code that runs this one jump deploys static files only for en_US and the store languages. If an admin user's interface language is something else (for example es_ES or zh_Hans_CN), that admin's settings page cannot load the new card scripts (404) and shows a note instead of the cards. Fix: run `bin/magento setup:static-content:deploy -f en_US <every store and admin language>` and `bin/magento cache:flush` once. Upgrades from 1.2.0 on include the admin languages by themselves.
- **Marketplace edition**: updates come through Adobe Commerce; the module never downloads code by itself.

## Authorize your store (download edition, version 1.1.0 and later)
The bar is free, but the download edition must be linked once to a **free GetDropFlow account**: Stores > Configuration > Sales > Free Shipping Progress Bar > press **Log in to GetDropFlow to authorize**, log in on the page that opens, check the code and press **Allow**. No key to copy. Until then the bar is not shown to customers; the cart, checkout and orders are never touched.
- An authorized store keeps working for 30 days when the GetDropFlow website cannot be reached; only the website's clear "store removed / revoked" answer locks it at once.
- If a paid plan ended, a blue note is shown and the free bar keeps working.
- **Privacy:** only the web address of your store and the e-mail of the account you log in with are shared; the store keeps its own token (not your account key). A cron job asks the license server (license.getdropflow.com) every 6 hours; the storefront never contacts it.
- The Adobe Commerce Marketplace edition needs no authorization and never contacts any website.
- Step-by-step guide with screenshots: [English](docs/user-guide/AUTHORIZATION.en.md) · [中文](docs/user-guide/AUTHORIZATION.zh.md) · [Español](docs/user-guide/AUTHORIZATION.es.md).

## Configure
Stores > Configuration > Sales > **Free Shipping Progress Bar**.
For the automatic threshold, enable Stores > Configuration > Sales > Delivery Methods > **Free Shipping** and set a Minimum Order Amount.

## Supported themes
| Your theme | What to install | Status |
|---|---|---|
| Magento **Luma**, **Blank**, and themes built on them (most themes) | This module only | Tested: mini cart, cart page, product page |
| **Hyvä** (including the CSP build) | This module **and** the Hyvä compatibility package `getdropflow-module-free-shipping-bar-hyva-<version>-direct.zip` (same Releases page, unzip it into `app/code/GetDropFlow/`) | Tested: cart page, product page, cart drawer |
| **Breeze** (Swissup) | This module only (built in) | Tested: mini cart, cart page, product page |
| Other Luma-based themes | This module only | Usually work; if the bar does not appear, set a **custom position** (see `docs/THEMES.md`) |
| Headless storefronts (PWA Studio, Next.js, Vue Storefront, React) | Not supported | The module renders inside the Magento storefront |

Without the Hyvä compatibility package the bar does not appear on a Hyvä store (no error is shown). The one-click upgrade does not update the Hyvä package: use the release's `getdropflow-module-free-shipping-bar-hyva-<version>-upgrade.zip`. Every release lists a `SHA256SUMS.txt` for all its zips. Details, the CSP note and the custom-position steps: [`docs/THEMES.md`](docs/THEMES.md).

## Compatibility
Magento Open Source / Adobe Commerce 2.4.x, PHP 8.1+.

## Tests
Unit tests need only PHPUnit 10 (no Magento): `FSB_AUTOLOAD=/path/to/vendor/autoload.php phpunit`.
Script tests (no PHPUnit): `node Test/js/hyva-bar.test.js` and `bash Test/shell/release-assets.test.sh` (builds the release folder twice and checks names, checksums, versions and that both builds are byte-identical).

## License
MIT. Made by [GetDropFlow](https://getdropflow.com).
