<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model;

/**
 * Picks the "already purchased" amount the bar compares with the threshold. No Magento dependency (unit testable).
 *
 * Magento's Free Shipping method compares the threshold with the subtotal after discounts INCLUDING tax
 * (base_subtotal_with_discount + base_tax_amount of the shipping address) when prices are entered including tax and
 * the cart shows prices including tax. Everywhere else it uses the subtotal after discounts without tax.
 * The bar follows the same rule so that it agrees with the "Free Shipping" row at checkout.
 */
class PurchasedAmount
{
    /**
     * @param float $baseSubtotalWithDiscount subtotal after discounts, without tax (base currency)
     * @param float $baseTaxAmount tax amount of the shipping address (base currency)
     * @param bool $taxInclusive prices are entered including tax AND the cart shows the subtotal including tax
     *                           (see Config::freeShippingUsesTaxInclusive)
     * @return float
     */
    public static function resolve(
        float $baseSubtotalWithDiscount,
        float $baseTaxAmount,
        bool $taxInclusive
    ): float {
        if ($taxInclusive) {
            return $baseSubtotalWithDiscount + max(0.0, $baseTaxAmount);
        }
        return $baseSubtotalWithDiscount;
    }
}
