<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model;

use GetDropFlow\FreeShippingBar\Model\ProgressCalculator;
use GetDropFlow\FreeShippingBar\Model\TaxInclusiveSubtotal;
use PHPUnit\Framework\TestCase;

class TaxInclusiveSubtotalTest extends TestCase
{
    /**
     * @param float $expected
     * @param float $subtotal
     * @param float $tax
     * @param bool $includes
     * @param int $display
     * @dataProvider cases
     */
    public function testResolve(float $expected, float $subtotal, float $tax, bool $includes, int $display): void
    {
        $this->assertEqualsWithDelta($expected, (new TaxInclusiveSubtotal())->resolve($subtotal, $tax, $includes, $display), 0.0001);
    }

    /**
     * @return array
     */
    public static function cases(): array
    {
        return [
            'ASUS 928: prices incl. tax, shown incl. tax, 2 items' => [40.0, 36.95, 3.05, true, 2],
            'ASUS 928: 1 item' => [20.0, 18.48, 1.52, true, 2],
            'shown both' => [40.0, 36.95, 3.05, true, 3],
            'prices incl. tax but shown excl. tax: unchanged' => [36.95, 36.95, 3.05, true, 1],
            'prices excl. tax: unchanged' => [40.0, 40.0, 3.3, false, 2],
            'no tax yet (no address)' => [36.95, 36.95, 0.0, true, 2],
            'negative tax is ignored' => [36.95, 36.95, -1.0, true, 2],
        ];
    }

    public function testBarAgreesWithFreeShippingAtThreshold39(): void
    {
        $amount = (new TaxInclusiveSubtotal())->resolve(36.95, 3.05, true, 2);
        $r = (new ProgressCalculator())->calculate(39.0, $amount, false);
        $this->assertSame('done', $r['state']);
        $old = (new ProgressCalculator())->calculate(39.0, 36.95, false);
        $this->assertSame('progress', $old['state']);
    }
}
