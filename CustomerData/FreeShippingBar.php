<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\CustomerData;

use GetDropFlow\FreeShippingBar\Model\Access;
use GetDropFlow\FreeShippingBar\Model\CheckoutBasis;
use GetDropFlow\FreeShippingBar\Model\Config;
use GetDropFlow\FreeShippingBar\Model\AmountFormatter;
use GetDropFlow\FreeShippingBar\Model\SectionDataBuilder;
use GetDropFlow\FreeShippingBar\Model\SectionSettings;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\CustomerData\SectionSourceInterface;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Storefront data for the bar. Loaded by the browser, so full page cache stays intact.
 * Only reads the cart; never changes it.
 */
class FreeShippingBar implements SectionSourceInterface
{
    /**
     * @var Config
     */
    private $config;

    /**
     * @var SectionDataBuilder
     */
    private $builder;

    /**
     * @var CheckoutSession
     */
    private $checkoutSession;

    /**
     * @var AmountFormatter
     */
    private $formatter;

    /**
     * @var SectionSettings
     */
    private $settings;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var ResolverInterface
     */
    private $localeResolver;

    /**
     * @var Access
     */
    private $access;

    /**
     * @param Config $config
     * @param SectionDataBuilder $builder
     * @param CheckoutSession $checkoutSession
     * @param AmountFormatter $formatter
     * @param SectionSettings $settings
     * @param StoreManagerInterface $storeManager
     * @param ResolverInterface $localeResolver
     * @param Access $access
     */
    public function __construct(
        Config $config,
        SectionDataBuilder $builder,
        CheckoutSession $checkoutSession,
        AmountFormatter $formatter,
        SectionSettings $settings,
        StoreManagerInterface $storeManager,
        ResolverInterface $localeResolver,
        Access $access
    ) {
        $this->config = $config;
        $this->builder = $builder;
        $this->checkoutSession = $checkoutSession;
        $this->formatter = $formatter;
        $this->settings = $settings;
        $this->storeManager = $storeManager;
        $this->localeResolver = $localeResolver;
        $this->access = $access;
    }

    /**
     * @inheritDoc
     */
    public function getSectionData(): array
    {
        $store = $this->storeManager->getStore();
        $storeId = (int) $store->getId();
        $quote = $this->checkoutSession->getQuote();
        $isEmpty = !$quote->getId() || (float) $quote->getItemsQty() <= 0;
        $subtotal = $isEmpty ? 0.0 : (float) $quote->getBaseSubtotalWithDiscount();
        $includeTax = $this->config->usesTaxInclusiveAmount($storeId);
        if (!$isEmpty && $this->config->followsCarrierMinimum($storeId)) {
            // the threshold is Magento's Free Shipping minimum: compare the amount checkout compares (see CheckoutBasis)
            $address = $quote->getShippingAddress();
            $subtotal = (new CheckoutBasis())->amount(
                $this->config->catalogPricesIncludeTax($storeId),
                $includeTax,
                (float) $address->getBaseSubtotal(),
                (float) $address->getBaseSubtotalTotalInclTax(),
                (float) $address->getBaseDiscountAmount(),
                (float) $address->getBaseTaxAmount()
            );
            $includeTax = false; // already part of the amount
        }

        return $this->builder->build(
            (string) $store->getCode(),
            strtolower((string) strstr($this->localeResolver->getLocale() . '_', '_', true)),
            // not authorized: the bar is simply not shown (nothing else changes, the cart and checkout are never touched)
            $this->access->isAllowed() && $this->config->flag('general/enabled', $storeId),
            $this->config->getThreshold($storeId),
            $isEmpty,
            !$isEmpty && $quote->isVirtual(),
            $subtotal,
            $this->settings->get($storeId),
            function (float $baseAmount) use ($store): string {
                return $this->formatter->format($baseAmount, $store);
            },
            $this->config->coreCarrierDoesNotMakeFree($storeId),
            $isEmpty ? 0.0 : (float) $quote->getShippingAddress()->getBaseTaxAmount(),
            $includeTax,
            !$isEmpty && (bool) $quote->getShippingAddress()->getFreeShipping()
        );
    }
}
