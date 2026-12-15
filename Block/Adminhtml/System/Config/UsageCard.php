<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Block\Adminhtml\System\Config;

use GetDropFlow\FreeShippingBar\Model\Usage\UsageService;
use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;

/**
 * The "Usage statistics" card (download edition only, shown to an authorized store): what the daily check-in contains,
 * "View what will be sent" (exactly the text that would be sent) and "Check now". Opening the page contacts nobody.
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
        $preview = $this->usage->preview();
        if ($preview === '') {
            return ''; // not authorized: nothing would be sent, so there is nothing to explain
        }
        $config = [
            'url' => $this->getUrl('getdropflow_fsb/authorize/run'),
            'formKey' => $this->getFormKey(),
            'preview' => $preview,
            'texts' => $this->texts(),
        ];
        return '<tr id="row_' . $this->escapeHtmlAttr($element->getHtmlId()) . '"><td colspan="4">'
            . '<div id="gdf-fsb-usage" class="gdf-fsb-card" aria-live="polite">' . CardFallback::html() . '</div>'
            . '<script type="text/x-magento-init">' . (string) json_encode([
                '#gdf-fsb-usage' => ['GetDropFlow_FreeShippingBar/js/usage-card' => $config],
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) . '</script>'
            . '</td></tr>';
    }

    /**
     * All texts of the card, translated here so the browser code holds no language of its own.
     *
     * @return array
     */
    private function texts(): array
    {
        // phpcs:disable Generic.Files.LineLength -- a translatable sentence must stay in one piece
        return [
            'blurb' => (string) __('Usage statistics: once a day this plugin sends the GetDropFlow license server a small check-in: the plugin, Magento and PHP versions, and your store\'s country and language. It never sends customers, orders, product names, prices or e-mail addresses. It is sent after authorization, once a day and after an upgrade, and a failure changes nothing.'),
            'switch' => (string) __('You can turn this off at any time with "Send usage statistics" below. Authorization and upgrades are not affected. The license check still tells our server that your store is online (only the store address and the site token: no versions, country, language or numbers).'),
            'view' => (string) __('View what will be sent'),
            'checkNow' => (string) __('Check now'),
            'working' => (string) __('Please wait...'),
            'r_sent' => (string) __('Sent. The website received the check-in.'),
            'r_disabled' => (string) __('Usage statistics are off; nothing is sent.'),
            'r_not_due' => (string) __('Nothing to send right now.'),
            'r_not_authorized' => (string) __('This store is not authorized, so nothing is sent.'),
            'r_unsupported' => (string) __('The website does not accept the check-in yet. It will try again tomorrow.'),
            'r_failed' => (string) __('The website could not be reached. It will try again later; nothing else is affected.'),
        ];
        // phpcs:enable Generic.Files.LineLength
    }
}
