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
 * Download edition only. The "Invite friends and earn" card (the same card the other GetDropFlow plugins show): your
 * invite code and link, with a message you can copy. Shown to authorized stores only.
 */
class InviteCard extends Field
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
        $html = $this->cards->inviteHtml((string) $this->locale->getLocale());
        if ($html === '') {
            $html = '<p class="gdf-fsb-note">'
                . $this->escapeHtml((string) __('The invite card appears here when the GetDropFlow website answers. Nothing is lost if it does not.')) . '</p>';
        }
        return '<tr id="row_' . $this->escapeHtmlAttr($element->getHtmlId()) . '"><td colspan="4">' . $html . '</td></tr>';
    }
}
