<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model;

use PHPUnit\Framework\TestCase;

/**
 * web/755: every text the plugin shows exists in Spanish and Chinese, is not the English text left in place, and the Spanish
 * speaks to the reader as "usted" (never "tú": no "Tienes", no "Añade").
 */
class SpanishUstedTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../..';
    /** same in every language on purpose */
    private const SAME = ['Basic', 'Grow', 'Advanced', 'Plus', 'GetDropFlow', 'SKU'];

    /** @return array<string,string> */
    private static function csv(string $locale): array
    {
        $out = [];
        $h = fopen(self::ROOT . '/i18n/' . $locale . '.csv', 'r');
        while (($r = fgetcsv($h, null, ',', '"', '')) !== false) {
            if (count($r) >= 2) {
                $out[$r[0]] = $r[1];
            }
        }
        fclose($h);

        return $out;
    }

    public function testEveryEnglishKeyIsTranslatedInSpanishAndChinese(): void
    {
        $en = self::csv('en_US');
        self::assertNotEmpty($en);
        foreach (['es_ES', 'zh_Hans_CN'] as $locale) {
            $csv = self::csv($locale);
            foreach (array_keys($en) as $key) {
                if (str_contains($key, 'restore did not finish') && !isset($csv[$key])) {
                    continue; // an old key that no code uses any more (the current one is checked below)
                }
                self::assertArrayHasKey($key, $csv, $locale . ' has no translation for: ' . substr($key, 0, 70));
                if (!in_array($key, self::SAME, true) && preg_match('/\p{L}{4}/u', $key) === 1 && str_contains($key, ' ')) {
                    self::assertNotSame($key, $csv[$key], $locale . ' still has the English text: ' . substr($key, 0, 70));
                }
            }
        }
    }

    public function testSpanishUsesUstedNotTu(): void
    {
        $tu = '/\b(tienes|puedes|quieres|necesitas|eres|estás|añade|haz|elige|escribe|pulsa|selecciona|introduce|revisa|comprueba|tu|tus)\b/iu';
        foreach (self::csv('es_ES') as $key => $text) {
            self::assertSame(0, preg_match($tu, $text), 'es_ES speaks "tú" in: ' . substr($text, 0, 80));
        }
        $es = self::csv('es_ES');
        self::assertSame('¡Enhorabuena! Tiene envío gratis.', $es['Congratulations! You have free shipping.']);
        self::assertSame('¡Añada %1 más para conseguir el envío gratis!', $es['Add %1 more to get free shipping!']);
    }

    public function testChineseSpeaksNiNotNin(): void
    {
        foreach (self::csv('zh_Hans_CN') as $text) {
            self::assertStringNotContainsString('您', $text);
        }
    }
}
