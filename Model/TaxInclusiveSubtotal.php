<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model;

/**
 * Which cart amount the bar compares with the threshold. No Magento dependency, so it is unit tested directly.
 *
 * Magento Free Shipping compares the threshold with the tax-inclusive subtotal after discounts when prices are
 * entered including tax. The bar must use the same number, otherwise it says "Add $2.05 more" while checkout
 * already offers Free. Every other store keeps the old behaviour (subtotal after discounts, without tax).
 */
class TaxInclusiveSubtotal
{
    /** tax/cart_display/subtotal values: 1 = excluding tax, 2 = including tax, 3 = both */
    private const DISPLAY_EXCL = 1;

    /**
     * @param float $baseSubtotalWithDiscount base subtotal after discounts, without tax
     * @param float $baseTaxAmount tax on the goods (shipping tax already removed by the caller)
     * @param bool $priceIncludesTax catalog prices are entered including tax (tax/calculation/price_includes_tax)
     * @param int $cartDisplaySubtotal tax/cart_display/subtotal
     * @return float
     */
    public function resolve(
        float $baseSubtotalWithDiscount,
        float $baseTaxAmount,
        bool $priceIncludesTax,
        int $cartDisplaySubtotal
    ): float {
        if (!$priceIncludesTax || $cartDisplaySubtotal === self::DISPLAY_EXCL || $baseTaxAmount <= 0.0) {
            return $baseSubtotalWithDiscount;
        }
        return round($baseSubtotalWithDiscount + $baseTaxAmount, 4);
    }
}
