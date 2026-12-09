<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Block\Adminhtml\System\Config;

use GetDropFlow\FreeShippingBar\Model\Network\PageCards;
use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Locale\ResolverInterface;

/**
 * Download edition only. The "Announcements" group at the top of the settings page: news and the promo card from the
 * GetDropFlow website (the same back office as the other GetDropFlow plugins). Shown to authorized stores only (the
 * settings groups are hidden while the store is locked). Nothing is fetched by the browser.
 */
class NewsCard extends Field
{
    /** @var PageCards */
    private $cards;
    /** @var ResolverInterface */
    private $locale;

    /**
     * @param Context $context
     * @param PageCards $cards
     * @param ResolverInterface $locale
     * @param array $data
     */
    public function __construct(Context $context, PageCards $cards, ResolverInterface $locale, array $data = [])
    {
        parent::__construct($context, $data);
        $this->cards = $cards;
        $this->locale = $locale;
    }

    /**
     * @inheritDoc
     */
    public function render(AbstractElement $element): string
    {
        $html = $this->cards->announcementsHtml((string) $this->locale->getLocale());
        if ($html === '') {
            $html = '<p class="gdf-fsb-note">'
                . $this->escapeHtml((string) __('No announcements right now. News from GetDropFlow appears here.')) . '</p>';
        }
        return '<tr id="row_' . $this->escapeHtmlAttr($element->getHtmlId()) . '"><td colspan="4">' . $html . '</td></tr>';
    }
}
