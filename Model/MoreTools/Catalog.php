<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\MoreTools;

/**
 * Fixed list of "More tools" shown at the bottom of the settings page.
 * Static on purpose: nothing is downloaded, the list only changes with a new module version.
 * To add a tool, add one entry. Descriptions are plain English source strings translated with __().
 */
class Catalog
{
    /**
     * Returns the fixed list of tools shown in the "More tools" panel.
     *
     * Links point to the official site path matching the admin language (en, zh or es);
     * any other language falls back to en. Nothing is downloaded.
     *
     * @param string $locale admin locale code such as en_US, zh_Hans_CN or es_ES
     * @return array[] each item has name, url, host and description
     */
    public function getItems(string $locale = 'en_US'): array
    {
        $lang = $this->siteLanguage($locale);
        return [
            [
                'name' => 'GetDropFlow',
                'url' => 'https://getdropflow.com/' . $lang . '/',
                'host' => 'getdropflow.com',
                'description' => 'Dropshipping plugin for Magento 2: import AliExpress products, keep prices and '
                    . 'stock in sync, and send order tracking numbers back to your store.',
            ],
            [
                'name' => 'GetDropFlow Personalizer',
                'url' => 'https://getdropflow.com/' . $lang . '/features/',
                'host' => 'getdropflow.com',
                'description' => 'Let customers personalize products (text, photos, star maps) before checkout, and '
                    . 'send print-ready files to your supplier.',
            ],
        ];
    }

    /**
     * Maps a Magento locale code to the site language path.
     *
     * @param string $locale
     * @return string en, zh or es
     */
    public function siteLanguage(string $locale): string
    {
        $prefix = strtolower(substr(trim($locale), 0, 2));
        return in_array($prefix, ['zh', 'es'], true) ? $prefix : 'en';
    }
}
