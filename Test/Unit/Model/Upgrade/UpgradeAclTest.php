<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model\Upgrade;

use PHPUnit\Framework\TestCase;

/**
 * The one-click upgrade replaces module code, so it has its own permission, apart from the settings page
 * permission (which also opens the authorization card).
 */
class UpgradeAclTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';

    private function read(string $rel): string
    {
        return (string) file_get_contents(self::ROOT . '/' . $rel);
    }

    public function testAclDeclaresASeparateUpgradeResourceWithAClearTitle(): void
    {
        $xml = simplexml_load_string($this->read('etc/acl.xml'));
        $this->assertNotFalse($xml);
        $found = $xml->xpath('//resource[@id="GetDropFlow_FreeShippingBar::upgrade"]');
        $this->assertCount(1, $found);
        $this->assertStringContainsString('Upgrade', (string) $found[0]['title']);
        $this->assertCount(1, $xml->xpath('//resource[@id="GetDropFlow_FreeShippingBar::config"]'));
    }

    public function testUpgradeControllersUseTheUpgradeResourceAndAuthorizeKeepsConfig(): void
    {
        $this->assertStringContainsString("ADMIN_RESOURCE = 'GetDropFlow_FreeShippingBar::upgrade'", $this->read('Controller/Adminhtml/Upgrade/AbstractUpgrade.php'));
        foreach (['Check', 'Start', 'Status'] as $name) {
            $src = $this->read('Controller/Adminhtml/Upgrade/' . $name . '.php');
            $this->assertStringNotContainsString('ADMIN_RESOURCE', $src, $name . ' must inherit the upgrade resource');
            $this->assertStringContainsString('extends AbstractUpgrade', $src, $name);
        }
        $this->assertStringContainsString("ADMIN_RESOURCE = 'GetDropFlow_FreeShippingBar::config'", $this->read('Controller/Adminhtml/Authorize/Run.php'));
    }

    public function testTheUpgradeCardIsHiddenWithoutThePermission(): void
    {
        $src = $this->read('Block/Adminhtml/System/Config/UpgradeCard.php');
        $this->assertMatchesRegularExpression('/isAllowed\(self::UPGRADE_RESOURCE\)\)\s*\{\s*(\/\/[^\n]*\n\s*)?return \'\';/', $src);
        $this->assertStringContainsString("UPGRADE_RESOURCE = 'GetDropFlow_FreeShippingBar::upgrade'", $src);
    }

    public function testTheNewPermissionTitleIsTranslated(): void
    {
        foreach (['en_US', 'es_ES', 'zh_Hans_CN'] as $loc) {
            $this->assertStringContainsString('"Upgrade Free Shipping Bar (replaces code)",', $this->read('i18n/' . $loc . '.csv'), $loc);
        }
    }

    public function testEveryAclTitleFitsTheMagentoAclXsdLimit(): void
    {
        $xml = simplexml_load_string($this->read('etc/acl.xml'));
        $this->assertNotFalse($xml);
        foreach ($xml->xpath('//resource[@title]') as $node) {
            $this->assertLessThanOrEqual(50, mb_strlen((string)$node['title']), (string)$node['id']);
        }
    }
}
