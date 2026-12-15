<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Block\Adminhtml\System\Config;

/**
 * What a settings-page card shows until its script has loaded. When the script cannot be loaded (404: the static
 * files of this admin language were never deployed, e.g. after a one-click upgrade from 1.1.0 run by the old
 * engine) the card script never runs, so this stays: a clear sentence instead of an empty box. The script empties
 * the box as soon as it starts. web/1002 N992-1.
 */
class CardFallback
{
    /**
     * @return string HTML to put inside the card's div
     */
    public static function html(): string
    {
        // phpcs:disable Generic.Files.LineLength -- a translatable sentence must stay in one piece
        $text = (string) __('The settings card could not be loaded because a file is missing for this admin language. The module itself keeps working. Ask your developer to run "php bin/magento setup:static-content:deploy -f en_US <your admin language, for example es_ES or zh_Hans_CN>" and then clear the cache, or see "Updating the module" in the user guide.');
        // phpcs:enable Generic.Files.LineLength
        // Hidden for 6 seconds so that nobody sees it while the script is simply still loading.
        return '<style>@keyframes gdf-fsb-fallback{to{visibility:visible}}</style>'
            . '<p class="gdf-fsb-card-fallback" style="visibility:hidden;animation:gdf-fsb-fallback 0s 6s forwards">'
            . htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
    }
}
