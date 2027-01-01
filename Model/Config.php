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
    private const CARRIER_TAX = 'carriers/freeshipping/tax_including';
    private const CATALOG_INCLUDES_TAX = 'tax/calculation/price_includes_tax';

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
     * Minimum order amount of Magento's Free Shipping method when that method is on and has a minimum, else null.
     *
     * @param int|string|null $storeId
     * @return float|null
     */
    private function carrierMinimum($storeId = null): ?float
    {
        if (!$this->scopeConfig->isSetFlag(self::CARRIER_ACTIVE, ScopeInterface::SCOPE_STORE, $storeId)) {
            return null;
        }
        $amount = (float) $this->scopeConfig->getValue(self::CARRIER_SUBTOTAL, ScopeInterface::SCOPE_STORE, $storeId);
        return $amount > 0 ? $amount : null;
    }

    /**
     * Free shipping threshold in base currency, or null when there is nothing to show. A custom amount is never
     * lower than what checkout really requires: when Magento's Free Shipping method is on with a higher minimum, that
     * minimum is used, so the bar never promises free shipping that checkout does not give.
     *
     * @param int|string|null $storeId
     * @return float|null
     */
    public function getThreshold($storeId = null): ?float
    {
        $carrier = $this->carrierMinimum($storeId);
        if ($this->value('threshold/source', $storeId) === ThresholdSource::CUSTOM) {
            $custom = (float) $this->value('threshold/custom_value', $storeId);
            if ($custom <= 0) {
                return null;
            }
            return $carrier !== null ? max($custom, $carrier) : $custom;
        }
        return $carrier;
    }

    /**
     * True when the amount the bar compares with the threshold must include tax: Magento's Free Shipping method is on
     * with "Include Tax to Amount" and the threshold in use is its minimum (always for the automatic source; for a
     * custom amount only when it is not higher than that minimum, see getThreshold).
     *
     * @param int|string|null $storeId
     * @return bool
     */
    public function usesTaxInclusiveAmount($storeId = null): bool
    {
        return $this->followsCarrierMinimum($storeId)
            && $this->scopeConfig->isSetFlag(self::CARRIER_TAX, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * True when the threshold in use is the minimum of Magento's Free Shipping method (always for the automatic source;
     * for a custom amount only when it is not higher than that minimum, see getThreshold). Only then does checkout
     * decide with the same amount as the bar, so only then the bar must use checkout's amount basis (CheckoutBasis).
     *
     * @param int|string|null $storeId
     * @return bool
     */
    public function followsCarrierMinimum($storeId = null): bool
    {
        $carrier = $this->carrierMinimum($storeId);
        if ($carrier === null) {
            return false;
        }
        if ($this->value('threshold/source', $storeId) !== ThresholdSource::CUSTOM) {
            return true;
        }
        return (float) $this->value('threshold/custom_value', $storeId) <= $carrier;
    }

    /**
     * Magento setting Stores > Configuration > Sales > Tax > Calculation Settings > Catalog Prices "Including Tax".
     *
     * @param int|string|null $storeId
     * @return bool
     */
    public function catalogPricesIncludeTax($storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::CATALOG_INCLUDES_TAX, ScopeInterface::SCOPE_STORE, $storeId);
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
