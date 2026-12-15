# Free Shipping Progress Bar — Hyvä compatibility module

Install this **in addition to** `getdropflow/module-free-shipping-bar` when your store uses a **Hyvä** theme (Alpine.js, no Knockout / RequireJS).
It shows the bar on the cart page, the product page and in the mini cart (the Hyvä cart drawer, above the items). If you set a custom mini cart position in the module settings (Theme Compatibility), the bar moves there instead.
On Luma / Blank and other non-Hyvä themes it does nothing, so it is safe to leave installed.

```
composer require getdropflow/module-free-shipping-bar-hyva
bin/magento module:enable GetDropFlow_FreeShippingBarHyva
bin/magento setup:upgrade
bin/magento cache:flush
```
(Download edition: unzip into `app/code/GetDropFlow/FreeShippingBarHyva/`, then run the same commands.)

**Updating:** the one-click upgrade of the main module does **not** update this module. Install the matching `getdropflow-module-free-shipping-bar-hyva-<version>-upgrade.zip` (or run `composer update getdropflow/module-free-shipping-bar-hyva`) every time you update the main module; its `UPGRADE.txt` has the steps. Each release also lists a `SHA256SUMS.txt` to check the downloads.

The version number is defined only in the main module's `composer.json`; the package script writes it into this module's `composer.json` when it builds the zip.

License: MIT.
