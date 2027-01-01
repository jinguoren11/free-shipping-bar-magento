<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model;

use GetDropFlow\FreeShippingBar\CustomerData\FreeShippingBar;
use GetDropFlow\FreeShippingBar\Model\Access;
use GetDropFlow\FreeShippingBar\Model\AmountFormatter;
use GetDropFlow\FreeShippingBar\Model\CheckoutBasis;
use GetDropFlow\FreeShippingBar\Model\Config;
use GetDropFlow\FreeShippingBar\Model\MessageBuilder;
use GetDropFlow\FreeShippingBar\Model\ProgressCalculator;
use GetDropFlow\FreeShippingBar\Model\SectionDataBuilder;
use GetDropFlow\FreeShippingBar\Model\SectionSettings;
use Magento\Checkout\Model\Session;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Quote\Model\Quote;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/Authorization/Support.php';
require_once __DIR__ . '/Authorization/MagentoStubs.php';

/**
 * AMT-4 (asus-1312): with catalog prices including tax the bar must compare the amount Magento's Free Shipping method
 * compares (base_subtotal_total_incl_tax + discount), also when "Include Tax to Amount" is off. Real storefront section
 * source, real builder, real calculator, real Config; only the cart and the settings are faked.
 */
class BarVsCheckoutInclTaxTest extends TestCase
{
    /**
     * @param array $cart keys: net, incl, discount (negative), tax, free, virtual
     * @param array $flags config flags
     * @param array $values config values
     * @return array section data
     */
    private function section(array $cart, array $flags, array $values, string $locale = 'en_US', string $code = 'default'): array
    {
        $cart += ['net' => 0.0, 'incl' => 0.0, 'discount' => 0.0, 'tax' => 0.0, 'free' => 0, 'virtual' => false, 'qty' => 2];
        $quote = new class ($cart) extends Quote {
            public $c = [];

            public function __construct($c = [])
            {
                $this->c = $c;
            }

            public function getId()
            {
                return 7;
            }

            public function getItemsQty()
            {
                return $this->c['qty'];
            }

            public function isVirtual()
            {
                return $this->c['virtual'];
            }

            public function getBaseSubtotalWithDiscount()
            {
                return $this->c['net'] + $this->c['discount'];
            }

            public function getShippingAddress()
            {
                $c = $this->c;
                return new class ($c) {
                    private $c;

                    public function __construct($c)
                    {
                        $this->c = $c;
                    }

                    public function getBaseSubtotal()
                    {
                        return $this->c['net'];
                    }

                    public function getBaseSubtotalTotalInclTax()
                    {
                        return $this->c['incl'];
                    }

                    public function getBaseDiscountAmount()
                    {
                        return $this->c['discount'];
                    }

                    public function getBaseTaxAmount()
                    {
                        return $this->c['tax'];
                    }

                    public function getFreeShipping()
                    {
                        return $this->c['free'];
                    }
                };
            }

            public function __call($name, $args)
            {
                throw new \LogicException('read only: ' . $name);
            }
        };

        $scope = $this->createMock(ScopeConfigInterface::class);
        $scope->method('isSetFlag')->willReturnCallback(static function ($path) use ($flags): bool {
            return (bool) ($flags[$path] ?? false);
        });
        $scope->method('getValue')->willReturnCallback(static function ($path) use ($values) {
            return $values[$path] ?? null;
        });
        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn(1);
        $store->method('getCode')->willReturn($code);
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($store);
        $resolver = $this->createStub(ResolverInterface::class);
        $resolver->method('getLocale')->willReturn($locale);
        $session = $this->getMockBuilder(Session::class)->disableOriginalConstructor()->onlyMethods(['getQuote'])->getMock();
        $session->method('getQuote')->willReturn($quote);
        $settings = $this->createStub(SectionSettings::class);
        $settings->method('get')->willReturn([
            'messages' => ['progress' => '', 'success' => '', 'empty' => ''], 'bar_color' => '#3b6ea5', 'show_bar' => true,
            'show_percent' => false, 'positions' => ['minicart' => true, 'cart' => true, 'product' => true],
            'selectors' => ['minicart' => '', 'cart' => '', 'product' => ''], 'placement' => 'after',
        ]);
        $symbol = $locale === 'de_DE' ? ' EUR' : '$';
        $formatter = $this->createStub(AmountFormatter::class);
        $formatter->method('format')->willReturnCallback(static function (float $a) use ($symbol): string {
            return $symbol === '$' ? '$' . number_format($a, 2) : number_format($a, 2) . $symbol;
        });
        $access = $this->createStub(Access::class);
        $access->method('isAllowed')->willReturn(true);

        $source = new FreeShippingBar(
            new Config($scope),
            new SectionDataBuilder(new ProgressCalculator(), new MessageBuilder()),
            $session,
            $formatter,
            $settings,
            $stores,
            $resolver,
            $access
        );
        return $source->getSectionData();
    }

    private function flags(bool $priceInclTax, bool $taxFlag = false): array
    {
        return [
            'carriers/freeshipping/active' => true,
            'carriers/freeshipping/tax_including' => $taxFlag,
            'tax/calculation/price_includes_tax' => $priceInclTax,
            'getdropflow_fsb/general/enabled' => true,
        ];
    }

    private function values(string $threshold = '40', string $source = 'magento', string $custom = ''): array
    {
        return [
            'carriers/freeshipping/free_shipping_subtotal' => $threshold,
            'getdropflow_fsb/threshold/source' => $source,
            'getdropflow_fsb/threshold/custom_value' => $custom,
        ];
    }

    /** The reported case: two items of $20 incl. tax, net 36.36, tax 3.64, threshold 40, core tax flag OFF. */
    public function testAmt4PriceIncludesTaxReachesTheThresholdAtTheGrossAmount(): void
    {
        $cart = ['net' => 36.36, 'incl' => 40.0, 'tax' => 3.64];
        $d = $this->section($cart, $this->flags(true), $this->values());
        $this->assertSame('done', $d['state']);
        $this->assertSame('Congratulations! You have free shipping.', $d['message']);
    }

    public function testAmt4PriceIncludesTaxBelowTheThresholdShowsTheGrossGap(): void
    {
        // $18 + $18 gross = $36: checkout needs $4.00 more, not $7.27 (as the net amount 32.73 would say)
        $cart = ['net' => 32.73, 'incl' => 36.0, 'tax' => 3.27];
        $d = $this->section($cart, $this->flags(true), $this->values());
        $this->assertSame('progress', $d['state']);
        $this->assertSame('Add $4.00 more to get free shipping!', $d['message']);
        $this->assertSame(90, $d['percent']);
    }

    public function testAmt4PriceIncludesTaxAboveTheThreshold(): void
    {
        $d = $this->section(['net' => 45.45, 'incl' => 50.0, 'tax' => 4.55], $this->flags(true), $this->values());
        $this->assertSame('done', $d['state']);
    }

    public function testAmt4DiscountIsSubtractedFromTheGrossAmount(): void
    {
        // gross 50 - discount 12 = 38 < 40: still $2.00 to go (core: base_subtotal_total_incl_tax + base_discount_amount)
        $cart = ['net' => 45.45, 'incl' => 50.0, 'discount' => -12.0, 'tax' => 3.4];
        $d = $this->section($cart, $this->flags(true), $this->values());
        $this->assertSame('Add $2.00 more to get free shipping!', $d['message']);
        // gross 50 - discount 10 = 40: reached
        $cart['discount'] = -10.0;
        $this->assertSame('done', $this->section($cart, $this->flags(true), $this->values())['state']);
    }

    public function testAmt4CatalogPricesExcludingTaxAreUnchanged(): void
    {
        // price_includes_tax off and the core tax flag off: the net subtotal decides, tax is ignored
        $d = $this->section(['net' => 36.0, 'incl' => 39.6, 'tax' => 3.6], $this->flags(false), $this->values());
        $this->assertSame('Add $4.00 more to get free shipping!', $d['message']);
    }

    public function testAmt4TaxFlagOnStillAddsTheTaxToTheDiscountedSubtotal(): void
    {
        // AMT-1 behaviour kept: net 40 + tax 4 = 44 reaches 44
        $d = $this->section(['net' => 40.0, 'incl' => 44.0, 'tax' => 4.0], $this->flags(false, true), $this->values('44'));
        $this->assertSame('done', $d['state']);
    }

    public function testAmt4EurSiteAndSecondStoreViewFollowTheSameBasis(): void
    {
        $cart = ['net' => 36.36, 'incl' => 40.0, 'tax' => 3.64];
        $d = $this->section($cart, $this->flags(true), $this->values(), 'de_DE', 'store_de');
        $this->assertSame('done', $d['state']);
        $this->assertSame('store_de', $d['store_code']);
        $d = $this->section(['net' => 32.73, 'incl' => 36.0, 'tax' => 3.27], $this->flags(true), $this->values(), 'de_DE', 'store_de');
        $this->assertSame('Add 4.00 EUR more to get free shipping!', $d['message']);
    }

    public function testAmt4VirtualOnlyCartStaysHidden(): void
    {
        $d = $this->section(['net' => 36.36, 'incl' => 40.0, 'virtual' => true], $this->flags(true), $this->values());
        $this->assertFalse($d['visible']);
    }

    public function testAmt4CustomThresholdAboveTheCarrierMinimumKeepsTheOldBasis(): void
    {
        // custom 100 > carrier 40: checkout's minimum is not the bar's threshold, the bar keeps its own comparison
        $d = $this->section(['net' => 36.36, 'incl' => 40.0, 'tax' => 3.64], $this->flags(true), $this->values('40', 'custom', '100'));
        $this->assertSame('progress', $d['state']);
        $this->assertSame('Add $63.64 more to get free shipping!', $d['message']);
    }

    public function testAmt4FreeByCartRuleStillWins(): void
    {
        $d = $this->section(['net' => 10.0, 'incl' => 11.0, 'free' => 1], $this->flags(true), $this->values());
        $this->assertSame('done', $d['state']);
    }

    public function testCheckoutBasisMirrorsCore(): void
    {
        $b = new CheckoutBasis();
        // prices incl. tax, flag off: gross + discount
        $this->assertEqualsWithDelta(38.0, $b->amount(true, false, 45.45, 50.0, -12.0, 3.4), 0.001);
        // prices excl. tax, flag off: net + discount
        $this->assertEqualsWithDelta(33.45, $b->amount(false, false, 45.45, 50.0, -12.0, 3.4), 0.001);
        // flag on: (net + discount) + tax, whatever the catalog setting
        $this->assertEqualsWithDelta(36.85, $b->amount(false, true, 45.45, 50.0, -12.0, 3.4), 0.001);
        $this->assertEqualsWithDelta(36.85, $b->amount(true, true, 45.45, 50.0, -12.0, 3.4), 0.001);
        // flag on but the tax-inclusive amount is 0: core falls back to the package value
        $this->assertEqualsWithDelta(0.0, $b->amount(true, true, 0.0, 0.0, 0.0, 0.0), 0.001);
    }
}
