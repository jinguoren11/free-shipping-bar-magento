<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Block\Adminhtml\System\Config;

use GetDropFlow\FreeShippingBar\Model\Announcements\AnnouncementService;
use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Locale\ResolverInterface;

/**
 * Announcements and the promo card at the top of the settings page (download edition only): the same signed feed as
 * the other GetDropFlow plugins. Shows nothing (no empty box) when there is nothing to announce or the store is not
 * authorized. The server's answer is kept for an hour, so opening the page is quiet.
 */
class AnnouncementsCard extends Field
{
    /** @var AnnouncementService */
    private $service;
    /** @var ResolverInterface */
    private $locale;

    /**
     * @param Context $context
     * @param AnnouncementService $service
     * @param ResolverInterface $locale
     * @param array $data
     */
    public function __construct(Context $context, AnnouncementService $service, ResolverInterface $locale, array $data = [])
    {
        parent::__construct($context, $data);
        $this->service = $service;
        $this->locale = $locale;
    }

    /**
     * @inheritDoc
     */
    public function render(AbstractElement $element): string
    {
        $html = $this->service->html((string) $this->locale->getLocale());
        if ($html === '') {
            $html = '<p class="gdf-fsb-note">' . $this->escapeHtml((string) __('No announcements right now.')) . '</p>';
        }
        // the items come from the signed feed and are escaped by the component; the page's own CSP allows its inline script
        return '<tr id="row_' . $this->escapeHtmlAttr($element->getHtmlId()) . '"><td colspan="4">' . $html . '</td></tr>';
    }
}
