# Changelog

## 1.2.0
- Download edition, settings page (Stores > Configuration > Sales > Free Shipping Progress Bar): the five standard items of every GetDropFlow plugin are now complete.
  - **Announcements** card at the top: the signed announcements and promo card published on getdropflow.com (same feed as the other GetDropFlow plugins; kept for 1 hour; shows nothing when there is nothing to announce; the browser makes no request).
  - **Usage statistics** card (authorized stores): says what the daily check-in contains (plugin, Magento and PHP versions, country, language - no customers, orders, products, prices or e-mails), **View what will be sent** shows the exact text, **Check now** sends it at once. Sent after authorization, once a day and after an upgrade by Magento cron (hourly check, a random minute inside the hour); a failure is silent. "Disconnect this store" sends a one-line "disconnected" notice first.
  - **More tools** (promo slot) now also lists GetDropFlow Personalizer.
  - **More tools** links now follow the admin language (en, zh, es; anything else uses en) instead of always pointing to /en/. Still a fixed list, no network access.
  - **One-click upgrade race fix**: the upgrader first clears `generated/code` and `generated/metadata` itself (3 tries, 1 second apart); if `di:compile` reports "Directory not empty" it is retried twice before falling back. Commands now run through `proc_open`, and the last 500 characters of their output (secret-like values masked) are written to `upgrade.log`.
  - **Settings group titles renamed** to "Store authorization", "Plugin updates" and "Bar settings" (en, es, zh), so a Chinese language pack such as Mageplaza's no longer overrides the old generic titles.
  - **Maintenance mode on the update card**: a 503 answer now says the shop is in maintenance mode; any other bad answer says the shop did not give a normal answer (en, es, zh).
  - **Two packages for every release**: a note under Updates explains the manual-install package (`-direct.zip`) and the upgrade package (`-upgrade.zip`, built by `build/release-assets.sh`). The one-click upgrade button is unchanged.
- **Hyvä compatibility package**: every release now also ships `getdropflow-module-free-shipping-bar-hyva-<version>-upgrade.zip` (with `UPGRADE.txt`) next to the manual-install zip, and the upgrade package of the main module tells Hyvä stores to update the compat module too. Every release folder has a `SHA256SUMS.txt` for all zips; the zips are reproducible (same sources give the same bytes). The Hyvä version number is defined only in `composer.json`. The Hyvä stylesheet is a normal page-head link (one per page, also declared by the Hyvä package so it never goes missing) and the script is printed once per page instead of once per mount point (the "refresh once after a store view switch" flag is shared). Hyvä README brought up to date. New tests: Hyvä layout structure, package contents and versions, release script output.
- **One-click upgrade and manual upgrade now replace old static files** (web/992): the package files all have a fixed time stamp, so `setup:static-content:deploy -f` added new files but left an older deployed file with the same name (the admin kept the old `upgrade-card.js`, a storefront would keep an old bar JS/CSS). The upgrader now deletes this module's folders under `pub/static` and `var/view_preprocessed/pub/static` (only folders named exactly `GetDropFlow_FreeShippingBar`) before it deploys, also before the rebuild after a rollback; `UPGRADE.txt` and the upgrade guides (en, es, zh) say to do the same by hand.
- **Update card**: the result of an earlier upgrade ("done", or a failed/rolled-back one for another release) no longer hides **Upgrade now** when a newer release is found; the old status is forgotten.
- Tests: new unit tests for the announcements (feed signature/shape checks, card HTML, cache service). Upgrade guide for the download edition now in English, Spanish and Chinese (`docs/user-guide/UPGRADE-DOWNLOAD-EDITION.*.md`).
- The announcements and usage code are generated copies of the shared components of the GetDropFlow plugins (`build/sync-shared-components.php`, namespace changed, never edited by hand).
- The Marketplace edition is unchanged: none of this code is in it (the package script removes it and scans for leftovers).

## 1.1.1
- PHP 8.5 fix: removed the `curl_close()` calls (no effect since PHP 8.0, deprecated in PHP 8.5). Magento turns the deprecation into an exception, so on PHP 8.5 the "Log in to GetDropFlow to authorize" button failed with "this server cannot reach the website" and the one-click upgrade download could fail the same way. No other change.

## 1.1.0
- Download edition: **authorize the store once with a free GetDropFlow account** ("Log in to GetDropFlow to authorize", no key to copy). Until the store is authorized the bar is not shown on the storefront and the settings page shows only the Authorization card (plus Updates and More tools). The cart, checkout and orders are never touched.
- An authorized store keeps working for 30 days when the website cannot be reached (29 days yes, 31 days no); only the website's clear "store removed / revoked" answer locks it at once. A paid plan that ended shows a blue note and never locks. The store keeps its own site token (no license key is stored); a cron job checks every 6 hours, the storefront never contacts the website. Privacy: only the store address and the account e-mail are shared.
- Advanced option: enter a license key by hand. "Check now" and "Disconnect this store" buttons.
- The Marketplace edition is unchanged: no authorization, no network code.
- A store upgraded from 1.0.0 must authorize once (no grace period: the plugin had no existing users).
- Guides in English, Spanish and Chinese: `docs/user-guide/AUTHORIZATION.*.md`.
- Hyva: a store that is not authorized no longer shows the bar to first-time visitors (the page's starting state now asks the same access gate as the section).
- After an order is placed the bar no longer shows the old "Add $X more" amount on the next page (the cart signature is compared and the bar data reloaded).
- Bar data is re-checked against the cart when they disagree about an empty cart (Luma after an order) and invalidated when an order is placed at checkout.
- Manual key box: the typed key travels as `license_key` (Magento's own `key` URL parameter no longer clashes).
- Download edition: the data builder itself honours the authorization, so an older Hyva compat module left by a one-click upgrade cannot show the bar on a locked store.
- The "paid plan ended" note shows the date only (no plan code).
- Manual key box (round 1): separate messages for "not shaped like a key" and "the website does not know this key" (English, Spanish, Chinese).

## 1.0.0
- Download edition, one-click upgrade fixes after the first real-server test: the upgrade now really starts (the background command was refused because the page had already marked it "running"); it uses the same PHP version as the website and reports "did not start within 30 seconds" instead of hanging; a failure before anything was changed (bad checksum, damaged download) no longer rebuilds the shop or says "restored"; every failure reason and every step name is shown in English, Spanish and Chinese; the card waits quietly while the shop is in maintenance mode; a killed upgrade is restored by cron every minute or with `bin/magento getdropflow:fsb:upgrade --recover`, and its leftovers are removed; the engine uses Magento's Shell service and fewer direct PHP file calls (phpcs).
- First release: free shipping progress bar in the mini cart, cart page and product page; threshold read from Magento's Free Shipping method or set by hand; English, Spanish and Chinese texts.
- Download edition: one-click upgrade from the settings page (check, back up, install, automatic restore on failure). The Marketplace edition contains none of this code.
- Breeze (Swissup) support for the mini cart; the bar no longer shows invisible in a mini cart whose container has `font-size: 0`.
