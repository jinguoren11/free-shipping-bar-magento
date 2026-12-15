<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model\Upgrade;

use GetDropFlow\FreeShippingBar\Model\Upgrade\LocaleSet;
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
}
