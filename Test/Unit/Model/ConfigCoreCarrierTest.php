<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model;

use GetDropFlow\FreeShippingBar\Model\Config;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\TestCase;

/**
 * The bar must stay honest next to the GetDropFlow core carrier (carriers/dropshipkit) without depending on it.
 */
class ConfigCoreCarrierTest extends TestCase
{
    private function config(array $flags): Config
    {
        $scope = $this->createMock(ScopeConfigInterface::class);
        $scope->method('isSetFlag')->willReturnCallback(static function ($path) use ($flags): bool {
            return (bool) ($flags[$path] ?? false);
        });
        return new Config($scope);
    }

    public function testCoreAbsentKeepsDefaultBehaviour(): void
    {
        $this->assertFalse($this->config([])->coreCarrierDoesNotMakeFree());
    }

    public function testCoreInstalledButDisabledKeepsDefaultBehaviour(): void
    {
        $c = $this->config(['carriers/dropshipkit/active' => false, 'carriers/dropshipkit/merchant_pays_free' => false]);
        $this->assertFalse($c->coreCarrierDoesNotMakeFree());
    }

    public function testCoreEnabledAndMerchantPaysIsFree(): void
    {
        $c = $this->config(['carriers/dropshipkit/active' => true, 'carriers/dropshipkit/merchant_pays_free' => true]);
        $this->assertFalse($c->coreCarrierDoesNotMakeFree());
    }

    public function testCoreEnabledAndMerchantDoesNotPayIsNeutral(): void
    {
        $c = $this->config(['carriers/dropshipkit/active' => true, 'carriers/dropshipkit/merchant_pays_free' => false]);
        $this->assertTrue($c->coreCarrierDoesNotMakeFree());
    }
}
