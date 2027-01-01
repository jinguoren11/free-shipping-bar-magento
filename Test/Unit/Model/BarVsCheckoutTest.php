<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model;

use GetDropFlow\FreeShippingBar\Model\Config;
use GetDropFlow\FreeShippingBar\Model\MessageBuilder;
use GetDropFlow\FreeShippingBar\Model\ProgressCalculator;
use GetDropFlow\FreeShippingBar\Model\SectionDataBuilder;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\TestCase;

/**
 * AMT-1..3 (asus-1302): the bar must say what checkout will do. Real builder, real calculator, real Config.
 */
class BarVsCheckoutTest extends TestCase
{
    private function build(float $threshold, float $subtotal, float $tax = 0.0, bool $includeTax = false, bool $freeByRule = false): array
    {
        $builder = new SectionDataBuilder(new ProgressCalculator(), new MessageBuilder());
        return $builder->build(
            'default',
            'en',
            true,
            $threshold,
            false,
            false,
            $subtotal,
            ['positions' => ['cart' => true]],
            static function (float $amount): string {
                return '$' . number_format($amount, 2);
            },
            false,
            $tax,
            $includeTax,
            $freeByRule
        );
    }

    private function config(array $flags, array $values): Config
    {
        $scope = $this->createMock(ScopeConfigInterface::class);
        $scope->method('isSetFlag')->willReturnCallback(static function ($path) use ($flags): bool {
            return (bool) ($flags[$path] ?? false);
        });
        $scope->method('getValue')->willReturnCallback(static function ($path) use ($values) {
            return $values[$path] ?? null;
        });
        return new Config($scope);
    }

    public function testAmt1TaxInclusiveAmountReachesTheThreshold(): void
    {
        // threshold 44, subtotal 40 + 10 % tax = 44: checkout is free, so the bar must be too
        $d = $this->build(44.0, 40.0, 4.0, true);
        $this->assertSame('done', $d['state']);
        $this->assertSame('Congratulations! You have free shipping.', $d['message']);
    }

    public function testAmt1TaxInclusiveProgressUsesTheTaxedAmount(): void
    {
        $d = $this->build(50.0, 40.0, 4.0, true);
        $this->assertSame('progress', $d['state']);
        $this->assertSame('Add $6.00 more to get free shipping!', $d['message']);
    }

    public function testAmt1TaxIsIgnoredWhenTheCoreOptionIsOff(): void
    {
        $d = $this->build(44.0, 40.0, 4.0, false);
        $this->assertSame('Add $4.00 more to get free shipping!', $d['message']);
    }

    public function testAmt1ConfigFollowsTheCoreOption(): void
    {
        $on = ['carriers/freeshipping/active' => true, 'carriers/freeshipping/tax_including' => true];
        $vals = ['carriers/freeshipping/free_shipping_subtotal' => '44', 'getdropflow_fsb/threshold/source' => 'magento'];
        $this->assertTrue($this->config($on, $vals)->usesTaxInclusiveAmount());
        $this->assertFalse($this->config(['carriers/freeshipping/active' => true], $vals)->usesTaxInclusiveAmount());
        $this->assertFalse($this->config(['carriers/freeshipping/tax_including' => true], $vals)->usesTaxInclusiveAmount());
    }

    public function testAmt2CartRuleWithFreeShippingShowsTheReachedState(): void
    {
        $d = $this->build(50.0, 20.0, 0.0, false, true);
        $this->assertSame('done', $d['state']);
        $this->assertSame(100, $d['percent']);
        $this->assertSame('Congratulations! You have free shipping.', $d['message']);
    }

    public function testAmt2EmptyCartStaysEmptyEvenWithTheFlag(): void
    {
        $builder = new SectionDataBuilder(new ProgressCalculator(), new MessageBuilder());
        $d = $builder->build('default', 'en', true, 50.0, true, false, 0.0, [], static function (float $a): string {
            return '$' . number_format($a, 2);
        }, false, 0.0, false, true);
        $this->assertSame('empty', $d['state']);
    }

    public function testAmt3CustomThresholdBelowTheCarrierMinimumUsesTheCarrierMinimum(): void
    {
        $flags = ['carriers/freeshipping/active' => true];
        $vals = [
            'carriers/freeshipping/free_shipping_subtotal' => '80',
            'getdropflow_fsb/threshold/source' => 'custom',
            'getdropflow_fsb/threshold/custom_value' => '50',
        ];
        $this->assertSame(80.0, $this->config($flags, $vals)->getThreshold());
        $d = $this->build(80.0, 60.0);
        $this->assertSame('progress', $d['state']);
    }

    public function testAmt3CustomThresholdAboveOrWithoutCarrierIsKept(): void
    {
        $custom = ['getdropflow_fsb/threshold/source' => 'custom', 'getdropflow_fsb/threshold/custom_value' => '100'];
        $on = ['carriers/freeshipping/active' => true];
        $this->assertSame(100.0, $this->config($on, $custom + ['carriers/freeshipping/free_shipping_subtotal' => '80'])->getThreshold());
        $this->assertSame(100.0, $this->config([], $custom + ['carriers/freeshipping/free_shipping_subtotal' => '80'])->getThreshold());
        // carrier on but no minimum: nothing to raise the custom amount to
        $this->assertSame(100.0, $this->config($on, $custom)->getThreshold());
    }

    public function testAmt3TaxBasisOnlyWhenTheCarrierMinimumIsTheThresholdInUse(): void
    {
        $flags = ['carriers/freeshipping/active' => true, 'carriers/freeshipping/tax_including' => true];
        $low = ['carriers/freeshipping/free_shipping_subtotal' => '80', 'getdropflow_fsb/threshold/source' => 'custom', 'getdropflow_fsb/threshold/custom_value' => '50'];
        $high = ['carriers/freeshipping/free_shipping_subtotal' => '80', 'getdropflow_fsb/threshold/source' => 'custom', 'getdropflow_fsb/threshold/custom_value' => '100'];
        $this->assertTrue($this->config($flags, $low)->usesTaxInclusiveAmount());
        $this->assertFalse($this->config($flags, $high)->usesTaxInclusiveAmount());
    }
}
