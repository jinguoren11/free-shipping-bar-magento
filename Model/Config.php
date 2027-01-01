<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model;

use GetDropFlow\FreeShippingBar\Model\Config\Source\ThresholdSource;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads module settings and the Magento Free Shipping threshold. Read only.
 */
class Config
{
    private const PATH = 'getdropflow_fsb/';
    private const CARRIER_ACTIVE = 'carriers/freeshipping/active';
    private const CORE_ACTIVE = 'carriers/dropshipkit/active';
    private const CORE_PAYS = 'carriers/dropshipkit/merchant_pays_free';
    private const CARRIER_SUBTOTAL = 'carriers/freeshipping/free_shipping_subtotal';
    private const TAX_PRICE_INCLUDES = 'tax/calculation/price_includes_tax';
    private const TAX_CART_DISPLAY = 'tax/cart_display/subtotal';

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @var SelectorSanitizer
     */
    private $sanitizer;

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param SelectorSanitizer|null $sanitizer
     */
    public function __construct(ScopeConfigInterface $scopeConfig, ?SelectorSanitizer $sanitizer = null)
    {
        $this->scopeConfig = $scopeConfig;
        $this->sanitizer = $sanitizer ?: new SelectorSanitizer();
    }

    /**
     * Reads a yes/no module setting.
     *
     * @param string $key
     * @param int|string|null $storeId
     * @return bool
     */
    public function flag(string $key, $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::PATH . $key, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Reads a text module setting.
     *
     * @param string $key
     * @param int|string|null $storeId
     * @return string
     */
    public function value(string $key, $storeId = null): string
    {
        return (string) $this->scopeConfig->getValue(self::PATH . $key, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Free shipping threshold in base currency, or null when there is nothing to show.
     *
     * @param int|string|null $storeId
     * @return float|null
     */
    public function getThreshold($storeId = null): ?float
    {
        if ($this->value('threshold/source', $storeId) === ThresholdSource::CUSTOM) {
            $custom = (float) $this->value('threshold/custom_value', $storeId);
            return $custom > 0 ? $custom : null;
        }
        if (!$this->scopeConfig->isSetFlag(self::CARRIER_ACTIVE, ScopeInterface::SCOPE_STORE, $storeId)) {
            return null;
        }
        $amount = (float) $this->scopeConfig->getValue(self::CARRIER_SUBTOTAL, ScopeInterface::SCOPE_STORE, $storeId);
        return $amount > 0 ? $amount : null;
    }

    /**
     * True when Magento's Free Shipping compares the threshold with the subtotal including tax: prices are entered
     * including tax and the cart shows the subtotal including tax (display setting 2 = incl., 3 = both).
     *
     * @param int|string|null $storeId
     * @return bool
     */
    public function freeShippingUsesTaxInclusive($storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::TAX_PRICE_INCLUDES, ScopeInterface::SCOPE_STORE, $storeId)
            && in_array(
                (int) $this->scopeConfig->getValue(self::TAX_CART_DISPLAY, ScopeInterface::SCOPE_STORE, $storeId),
                [2, 3],
                true
            );
    }

    /**
     * True when the GetDropFlow core plugin's own carrier (carriers/dropshipkit) is installed and switched on but its
     * "I pay the shipping above the free-shipping threshold" is not Yes: reaching the threshold then does not make the
     * shipping free, so the bar must not promise it. Only reads config (no dependency on the core module): when the
     * core is not installed the setting does not exist and this is false, so the standalone behaviour is unchanged.
     *
     * @param int|string|null $storeId
     * @return bool
     */
    public function coreCarrierDoesNotMakeFree($storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::CORE_ACTIVE, ScopeInterface::SCOPE_STORE, $storeId)
            && !$this->scopeConfig->isSetFlag(self::CORE_PAYS, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Only accepts #rgb or #rrggbb so admin input can never break out of the style attribute.
     *
     * @param int|string|null $storeId
     * @return string
     */
    public function getBarColor($storeId = null): string
    {
        return BarColorRule::resolve($this->value('appearance/bar_color', $storeId));
    }

    /**
     * Custom mount position (CSS selector) for "minicart", "cart" or "product". Empty = standard position.
     *
     * @param string $position
     * @param int|string|null $storeId
     * @return string
     */
    public function getSelector(string $position, $storeId = null): string
    {
        return $this->sanitizer->selector($this->value('theme/selector_' . $position, $storeId));
    }

    /**
     * Where the bar goes relative to a custom position element.
     *
     * @param int|string|null $storeId
     * @return string before|after|prepend|append
     */
    public function getPlacement($storeId = null): string
    {
        return $this->sanitizer->placement($this->value('theme/placement', $storeId));
    }
}
