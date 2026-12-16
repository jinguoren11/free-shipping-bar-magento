<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model\Upgrade;

use PHPUnit\Framework\TestCase;

/**
 * web/1019 (asus-1015 problem 1): the Spanish release notes shown on the update card use "usted", like the rest of
 * the card, and name the button "Actualizar ahora (un clic)".
 */
class ReleaseNotesTest extends TestCase
{
    private const TU_FORMS = '/\b(pulsa|tu|tus|tuya|tuyo|tienes|puedes|actualizas|ejecuta después|autoriza|haz|abre|elige|usa la|inicia sesión)\b/iu';

    /**
     * @return array<string, array{string}>
     */
    public static function notesFiles(): array
    {
        $files = glob(__DIR__ . '/../../../../build/release-notes.*.json') ?: [];
        $out = [];
        foreach ($files as $file) {
            $out[basename($file)] = [$file];
        }
        return $out;
    }

    /**
     * @dataProvider notesFiles
     * @param string $file
     */
    public function testSpanishNotesUseUstedNotTu(string $file): void
    {
        $notes = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey('es', $notes);
        $this->assertSame(0, preg_match(self::TU_FORMS, $notes['es'], $m), basename($file) . ' uses a tu form: ' . ($m[0] ?? ''));
        $this->assertStringNotContainsString('Upgrade now', $notes['es'], 'the button is named in Spanish');
    }

    public function testRelease121NamesTheButtonLikeTheCard(): void
    {
        $notes = json_decode(
            (string) file_get_contents(__DIR__ . '/../../../../build/release-notes.1.2.1.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        $this->assertStringContainsString('Actualizar ahora (un clic)', $notes['es']);
        $this->assertStringContainsString('su tienda', $notes['es']);
        $this->assertStringContainsString('pulse', $notes['es']);
        $csv = (string) file_get_contents(__DIR__ . '/../../../../i18n/es_ES.csv');
        $this->assertStringContainsString('"Upgrade now (one click)","Actualizar ahora (un clic)"', $csv);
    }
}
