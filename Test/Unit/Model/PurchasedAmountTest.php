<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model;

use GetDropFlow\FreeShippingBar\Model\Config;
use GetDropFlow\FreeShippingBar\Model\PurchasedAmount;
use GetDropFlow\FreeShippingBar\Model\ProgressCalculator;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\TestCase;

/**
 * web/826 (from asus-928): in a tax-inclusive store Magento's Free Shipping compares the threshold with the subtotal
 * including tax, so the bar must too. Everything else stays as before.
 */
class PurchasedAmountTest extends TestCase
{
    public function testTaxInclusiveStoreUsesSubtotalPlusTax(): void
    {
        // asus-928: 2 items shown $40.00 (tax 3.05, net 36.95), threshold 39 -> Free
        $this->assertEqualsWithDelta(40.0, PurchasedAmount::resolve(36.95, 3.05, true), 0.0001);
    }

    public function testOtherStoresKeepSubtotalWithoutTax(): void
    {
        $this->assertEqualsWithDelta(36.95, PurchasedAmount::resolve(36.95, 3.05, false), 0.0001);
    }

    public function testNegativeTaxIsIgnored(): void
    {
        $this->assertEqualsWithDelta(20.0, PurchasedAmount::resolve(20.0, -1.0, true), 0.0001);
    }

    public function testBarAgreesWithFreeShippingAtTheThreshold(): void
    {
        $calc = new ProgressCalculator();
        $amount = PurchasedAmount::resolve(36.95, 3.05, true);
        $this->assertSame(ProgressCalculator::STATE_DONE, $calc->calculate(39.0, $amount, false)['state']);
        $one = PurchasedAmount::resolve(18.48, 1.52, true);
        $this->assertEqualsWithDelta(19.0, $calc->calculate(39.0, $one, false)['remaining'], 0.0001);
    }

    /**
     * @dataProvider settings
     */
    public function testConfigFlag(bool $includes, $display, bool $expected): void
    {
        $scope = $this->createMock(ScopeConfigInterface::class);
        $scope->method('isSetFlag')->willReturn($includes);
        $scope->method('getValue')->willReturn($display);
        $this->assertSame($expected, (new Config($scope))->freeShippingUsesTaxInclusive());
    }

    public function settings(): array
    {
        return [
            'incl + show incl' => [true, '2', true],
            'incl + show both' => [true, '3', true],
            'incl + show excl' => [true, '1', false],
            'excl + show incl' => [false, '2', false],
            'default store' => [false, null, false],
        ];
    }
}
