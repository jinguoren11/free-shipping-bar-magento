<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Block\Adminhtml\System\Config;

use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;

/**
 * Static text under "Updates" (download edition only): the two packages of every release and when to use which.
 * No network request, nothing collected.
 */
class PackagesCard extends Field
{
    /**
     * @param Context $context
     * @param array $data
     */
    public function __construct(Context $context, array $data = [])
    {
        parent::__construct($context, $data);
    }

    /**
     * @inheritDoc
     */
    public function render(AbstractElement $element): string
    {
        // phpcs:disable Generic.Files.LineLength -- a translatable sentence must stay in one piece
        $items = [
            (string) __('Manual install package (…-direct.zip): for a new store. Unpack it into app/code/GetDropFlow/FreeShippingBar, then run setup:upgrade.'),
            (string) __('Upgrade package (…-upgrade.zip): for a store that already has the module. Same files; the "Upgrade now (one click)" button above uses it for you, or unpack it over the old folder and run setup:upgrade.'),
            (string) __('If the one-click upgrade is not possible on your server, follow the step-by-step guide "Updating the module" in the user guide.'),
        ];
        // phpcs:enable Generic.Files.LineLength
        $list = '';
        foreach ($items as $item) {
            $list .= '<li>' . $this->escapeHtml($item) . '</li>';
        }
        return '<tr id="row_' . $this->escapeHtmlAttr($element->getHtmlId()) . '"><td colspan="4">'
            . '<div class="gdf-fsb-card"><strong>' . $this->escapeHtml((string) __('Two packages for every release'))
            . '</strong><ul>' . $list . '</ul></div></td></tr>';
    }
}
