<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model;

use GetDropFlow\FreeShippingBar\Model\BarColorRule;
use PHPUnit\Framework\TestCase;

/**
 * N968-1: the admin "Progress Bar Color" box must refuse anything that is not #rgb / #rrggbb, with a clear message in
 * all three languages; the storefront keeps falling back to the default blue.
 */
class BarColorRuleTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../..';

    /**
     * @dataProvider validColors
     */
    public function testValidColors(string $color): void
    {
        $this->assertTrue(BarColorRule::isValid($color));
        $this->assertSame($color, BarColorRule::resolve($color));
    }

    public static function validColors(): array
    {
        return [['#fff'], ['#FB0'], ['#3b6ea5'], ['#00AA00'], ['#12345a']];
    }

    /**
     * @dataProvider invalidColors
     */
    public function testInvalidColors(string $color): void
    {
        $this->assertFalse(BarColorRule::isValid($color));
        $this->assertSame('#3b6ea5', BarColorRule::resolve($color));
    }

    public static function invalidColors(): array
    {
        return [
            ['blue'], ['#12345'], ['#1234'], ['#1234567'], ['3b6ea5'], ['#ggg'], [''],
            ['red;} body{display:none'], ['#fff;x'], ['rgb(1,2,3)'],
        ];
    }

    public function testResolveTrimsSurroundingSpaces(): void
    {
        $this->assertSame('#abc', BarColorRule::resolve("  #abc \n"));
        $this->assertFalse(BarColorRule::isValid("#abc\n"));
    }

    public function testFieldIsWiredToTheBackendModel(): void
    {
        $sx = simplexml_load_string((string) file_get_contents(self::ROOT . '/etc/adminhtml/system.xml'));
        $this->assertNotFalse($sx);
        $node = $sx->xpath('//field[@id="bar_color"]/backend_model');
        $this->assertCount(1, $node);
        $this->assertSame('GetDropFlow\\FreeShippingBar\\Model\\Config\\Backend\\BarColor', trim((string) $node[0]));
        $this->assertFileExists(self::ROOT . '/Model/Config/Backend/BarColor.php');
    }

    public function testBackendModelUsesTheRuleAndRefusesInvalidValues(): void
    {
        $src = (string) file_get_contents(self::ROOT . '/Model/Config/Backend/BarColor.php');
        $this->assertStringContainsString('BarColorRule::isValid', $src);
        $this->assertStringContainsString('throw new LocalizedException', $src);
    }

    /**
     * @dataProvider locales
     */
    public function testNewAdminTextsAreTranslated(string $locale): void
    {
        $rows = [];
        foreach (file(self::ROOT . '/i18n/' . $locale . '.csv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $cols = str_getcsv($line, ',', '"', '');
            if (count($cols) >= 2) {
                $rows[$cols[0]] = $cols[1];
            }
        }
        $backend = (string) file_get_contents(self::ROOT . '/Model/Config/Backend/BarColor.php');
        $this->assertSame(1, preg_match("/__\\(\\s*'([^']+)'\\s*\\)/", $backend, $m));
        $this->assertArrayHasKey($m[1], $rows, $locale . ': color error message missing');
        $this->assertNotSame('', trim($rows[$m[1]]));

        $sx = simplexml_load_string((string) file_get_contents(self::ROOT . '/etc/adminhtml/system.xml'));
        $hint = trim((string) $sx->xpath('//group[@id="threshold"]/comment')[0]);
        $this->assertNotSame('', $hint);
        $this->assertArrayHasKey($hint, $rows, $locale . ': threshold hint missing');
        $this->assertNotSame('', trim($rows[$hint]));
    }

    public static function locales(): array
    {
        return [['en_US'], ['es_ES'], ['zh_Hans_CN']];
    }
}
