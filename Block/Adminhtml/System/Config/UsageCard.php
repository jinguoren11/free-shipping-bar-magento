<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Block\Adminhtml\System\Config;

use GetDropFlow\FreeShippingBar\Model\Network\UsageService;
use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;

/**
 * Download edition only. "Usage statistics": says in plain words what the daily check-in holds and shows the exact text
 * that would be sent ("View what will be sent"). Opening the page sends nothing; only the cron job reports.
 */
class UsageCard extends Field
{
    /** @var UsageService */
    private $usage;

    /**
     * @param Context $context
     * @param UsageService $usage
     * @param array $data
     */
    public function __construct(Context $context, UsageService $usage, array $data = [])
    {
        parent::__construct($context, $data);
        $this->usage = $usage;
    }

    /**
     * @inheritDoc
     */
    public function render(AbstractElement $element): string
    {
        // phpcs:disable Generic.Files.LineLength -- a translatable sentence must stay in one piece
        $blurb = (string) __("Usage statistics: once a day the bar sends the GetDropFlow license server a small check-in: the plugin, Magento and PHP versions, and your store's country and language. It never sends customers, orders, product names, prices or e-mail addresses. It is sent after authorization, once a day and after an upgrade, and a failure changes nothing. Disconnecting the store tells the website once that it was disconnected.");
        // phpcs:enable Generic.Files.LineLength
        $preview = $this->usage->preview();
        $detail = $preview === ''
            ? '<p>' . $this->escapeHtml((string) __('Nothing is sent until this store is authorized.')) . '</p>'
            : '<pre id="gdf-fsb-usage-text">' . $this->escapeHtml($preview) . '</pre>';
        return '<tr id="row_' . $this->escapeHtmlAttr($element->getHtmlId()) . '"><td colspan="4">'
            . '<div class="gdf-fsb-usage" id="gdf-fsb-usage"><p class="gdf-fsb-note">' . $this->escapeHtml($blurb) . '</p>'
            . '<details id="gdf-fsb-usage-details"><summary>' . $this->escapeHtml((string) __('View what will be sent')) . '</summary>'
            . $detail . '</details>'
            . '<p class="gdf-fsb-note">' . $this->escapeHtml((string) __('To ask the website now whether this store is still authorized, press "Check now" in the Authorization card above.')) . '</p>'
            . '</div></td></tr>';
    }
}
