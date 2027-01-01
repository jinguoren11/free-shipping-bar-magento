<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model\Upgrade;

use GetDropFlow\FreeShippingBar\Model\Upgrade\LocaleSet;
use GetDropFlow\FreeShippingBar\Model\Upgrade\UpgradeService;
use PHPUnit\Framework\TestCase;

/**
 * web/1001 N992-1: the static files of an upgrade are deployed for the admin users' languages too.
 */
class LocaleSetTest extends TestCase
{
    public function testAdminLanguagesAreAddedOnceAndEnUsComesFirst(): void
    {
        $this->assertSame(
            ['en_US', 'de_DE', 'es_ES', 'zh_Hans_CN'],
            LocaleSet::merge(['de_DE', 'en_US', 'de_DE'], ['es_ES', 'zh_Hans_CN', 'es_ES', 'en_US'])
        );
    }

    public function testOnlyEnUsWhenNothingIsKnown(): void
    {
        $this->assertSame(['en_US'], LocaleSet::merge([], []));
        $this->assertSame(['en_US'], LocaleSet::merge([''], ['', null]));
    }

    public function testChineseScriptCodesAreValid(): void
    {
        $this->assertTrue(LocaleSet::isValid('zh_Hans_CN'));
        $this->assertTrue(LocaleSet::isValid('zh_Hant_TW'));
        $this->assertTrue(LocaleSet::isValid('es_ES'));
        $this->assertSame(['en_US', 'zh_Hans_CN'], LocaleSet::merge(['zh_Hans_CN'], []), 'zh store views were dropped before');
    }

    public function testNothingThatCouldReachTheCommandLineIsKept(): void
    {
        $bad = ['es_ES; rm -rf /', '$(id)', 'es-ES', 'ES_es', 'es_ES ', 'es', '--force', 'a b', "es_ES\nx"];
        $this->assertSame(['en_US', 'es_ES'], LocaleSet::merge(array_merge($bad, ['es_ES']), $bad));
        foreach ($bad as $code) {
            $this->assertFalse(LocaleSet::isValid($code), $code);
        }
    }

    public function testFactoryReadsAdminLanguagesAndPassesThemToTheDeploy(): void
    {
        $src = (string) file_get_contents(__DIR__ . '/../../../../Model/Upgrade/ServiceFactory.php');
        $this->assertStringContainsString('interface_locale', $src);
        $this->assertStringContainsString('admin_user', $src);
        $this->assertStringContainsString('LocaleSet::merge(', $src);
        $this->assertStringNotContainsString('$locales[$code] = $code', $src, 'old store-only list is gone');
    }

    /**
     * web/1019 (asus-1015 problem 2): after a one-click upgrade an es_ES / zh_Hans_CN admin saw three blank cards
     * because that language was in no store view and (for a session-only language switch) not in admin_user either.
     */
    public function testLanguagesTheModuleIsTranslatedIntoAreAlwaysDeployed(): void
    {
        $shipped = LocaleSet::shipped(__DIR__ . '/../../../..');
        $this->assertSame(['en_US', 'es_ES', 'zh_Hans_CN'], $shipped, 'one i18n csv per language');
        $this->assertSame(['en_US', 'de_DE', 'es_ES', 'zh_Hans_CN'], LocaleSet::merge(['de_DE'], [], $shipped));
        $this->assertSame(['en_US', 'es_ES', 'zh_Hans_CN'], LocaleSet::merge([], [], $shipped), 'no store, no admin language known');
        $this->assertSame([], LocaleSet::shipped('/nonexistent/path'));
    }

    public function testFactoryPassesTheShippedLanguagesAndTheLogNamesTheDeployedLanguages(): void
    {
        $factory = (string) file_get_contents(__DIR__ . '/../../../../Model/Upgrade/ServiceFactory.php');
        $this->assertStringContainsString('LocaleSet::shipped($moduleDir)', $factory);
        $service = (string) file_get_contents(__DIR__ . '/../../../../Model/Upgrade/UpgradeService.php');
        $this->assertStringContainsString("'static files will be deployed for: '", $service);
    }

    /**
     * Success and rollback both rebuild with rebuildCommands(); Luma and Hyva both need the plain deploy of all
     * themes (no --theme / -t), so the Hyva storefront files of the module are deployed with the same call.
     */
    public function testRebuildDeploysEveryLanguageForAllThemesInSuccessAndRollback(): void
    {
        $service = (new \ReflectionClass(UpgradeService::class))->newInstanceWithoutConstructor();
        foreach (['productionMode' => true, 'locales' => ['en_US', 'es_ES', 'zh_Hans_CN']] as $property => $value) {
            $prop = new \ReflectionProperty(UpgradeService::class, $property);
            $prop->setAccessible(true);
            $prop->setValue($service, $value);
        }
        $commands = $service->rebuildCommands();
        $deploy = array_values(array_filter($commands, static function (array $c): bool {
            return $c[0] === 'setup:static-content:deploy';
        }));
        $this->assertCount(1, $deploy);
        $this->assertSame(['setup:static-content:deploy', '-f', 'en_US', 'es_ES', 'zh_Hans_CN'], $deploy[0]);
        $this->assertNotContains('--theme', $deploy[0]);
        $this->assertNotContains('-t', $deploy[0]);
        $src = (string) file_get_contents(__DIR__ . '/../../../../Model/Upgrade/UpgradeService.php');
        $this->assertSame(
            1,
            substr_count($src, 'foreach ($this->rebuildCommands() as $arguments)'),
            'one rebuild routine (rebuildKeepingStatic)'
        );
        $this->assertSame(
            2,
            substr_count($src, '$this->rebuildKeepingStatic();'),
            'the rollback path (after a failed step and after a kill) uses the same rebuild commands'
        );
    }

    public function testHyvaCompatModuleHasNoLanguageOfItsOwn(): void
    {
        $root = __DIR__ . '/../../../../Compat/Hyva';
        $this->assertDirectoryDoesNotExist($root . '/i18n');
        $this->assertDirectoryDoesNotExist($root . '/view/adminhtml');
        $this->assertDirectoryExists($root . '/view/frontend/web');
    }
}
