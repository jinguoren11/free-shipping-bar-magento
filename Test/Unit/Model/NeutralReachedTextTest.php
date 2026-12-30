<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model;

use PHPUnit\Framework\TestCase;

/**
 * The neutral "reached" text must exist in every shipped language file (es with usted, zh with 你 not 您).
 */
class NeutralReachedTextTest extends TestCase
{
    private const KEY = 'You have reached the minimum order amount. Shipping is calculated at checkout.';

    private function translation(string $file): string
    {
        $fh = fopen(__DIR__ . '/../../../i18n/' . $file . '.csv', 'r');
        while (($row = fgetcsv($fh)) !== false) {
            if (($row[0] ?? '') === self::KEY) {
                fclose($fh);
                return (string) $row[1];
            }
        }
        fclose($fh);
        return '';
    }

    public function testEveryLanguageFileHasIt(): void
    {
        foreach (glob(__DIR__ . '/../../../i18n/*.csv') as $f) {
            $this->assertNotSame('', $this->translation(basename($f, '.csv')), basename($f));
        }
    }

    public function testNoFreeShippingPromiseInTranslations(): void
    {
        $this->assertStringNotContainsString('gratis', mb_strtolower($this->translation('es_ES')));
        $this->assertStringNotContainsString('免运费', $this->translation('zh_Hans_CN'));
        $this->assertStringNotContainsString('免费', $this->translation('zh_Hans_CN'));
    }

    public function testRegister(): void
    {
        $this->assertStringContainsString('Ha alcanzado', $this->translation('es_ES'));
        $this->assertStringNotContainsString('您', $this->translation('zh_Hans_CN'));
        $this->assertStringContainsString('你', $this->translation('zh_Hans_CN'));
    }
}
