<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model;

/**
 * The amount Magento's Free Shipping method compares with its minimum, reproduced from core
 * (Magento\Quote\Model\Quote\Address::requestShippingRates and
 * Magento\OfflineShipping\Model\Carrier\Freeshipping::isFreeShippingRequired). Pure math, no Magento dependency.
 */
class CheckoutBasis
{
    /**
     * @param bool $catalogPricesIncludeTax tax/calculation/price_includes_tax: core then uses base_subtotal_total_incl_tax
     *                                      instead of base_subtotal for the package value
     * @param bool $taxIncludingFlag carriers/freeshipping/tax_including ("Include Tax to Amount")
     * @param float $baseSubtotal shipping address base_subtotal (before discount, as collected)
     * @param float $baseSubtotalInclTax shipping address base_subtotal_total_incl_tax
     * @param float $baseDiscountAmount shipping address base_discount_amount (negative or 0, as Magento stores it)
     * @param float $baseTaxAmount shipping address base_tax_amount
     * @return float
     */
    public function amount(
        bool $catalogPricesIncludeTax,
        bool $taxIncludingFlag,
        float $baseSubtotal,
        float $baseSubtotalInclTax,
        float $baseDiscountAmount,
        float $baseTaxAmount
    ): float {
        // Address::requestShippingRates: package value with discount
        $subtotal = $catalogPricesIncludeTax ? $baseSubtotalInclTax : $baseSubtotal;
        $amount = $subtotal + $baseDiscountAmount;
        // Freeshipping::isFreeShippingRequired: with "Include Tax to Amount" the request's
        // base_subtotal_with_discount_incl_tax (= base_subtotal_with_discount + base_tax_amount) wins when it is not 0
        if ($taxIncludingFlag) {
            $withTax = ($baseSubtotal + $baseDiscountAmount) + $baseTaxAmount;
            if ($withTax != 0.0) {
                $amount = $withTax;
            }
        }
        return $amount;
    }
}
