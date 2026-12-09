<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model\Authorization;

use GetDropFlow\FreeShippingBar\Model\Authorization\PlanLabel;
use PHPUnit\Framework\TestCase;

/**
 * web/505 (N771-3): the card never shows the website's internal plan codes; and the Chinese / Spanish texts keep one
 * form of address (zh: 你, es: usted) and the real button names.
 */
class PlanLabelTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';

    public function testInternalCodesBecomePublicNames(): void
    {
        $this->assertSame('Free', PlanLabel::of('grant'));
        $this->assertSame('Basic', PlanLabel::of('starter'));
        $this->assertSame('Grow', PlanLabel::of('growth'));
        $this->assertSame('Advanced', PlanLabel::of('pro'));
        $this->assertSame('Plus', PlanLabel::of('business'));
        $this->assertSame('', PlanLabel::of('something_new'));
        $this->assertSame('Free', PlanLabel::shown('grant'));
        $this->assertSame('', PlanLabel::shown('something_new'));
    }

    private function csv(string $locale): array
    {
        $rows = [];
        foreach (file(self::ROOT . '/i18n/' . $locale . '.csv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $c = str_getcsv($line, ',', '"', '');
            if (count($c) >= 2) {
                $rows[$c[0]] = $c[1];
            }
        }
        return $rows;
    }

    public function testEveryPlanNameAndTheEmptyAnnouncementsLineAreTranslated(): void
    {
        foreach (['es_ES', 'zh_Hans_CN'] as $locale) {
            $rows = $this->csv($locale);
            foreach (['Free', 'Basic', 'Grow', 'Advanced', 'Plus', 'No announcements right now.'] as $k) {
                $this->assertArrayHasKey($k, $rows, $locale . ' ' . $k);
            }
        }
    }

    public function testChineseUsesNiAndSpanishUsesUsted(): void
    {
        foreach ($this->csv('zh_Hans_CN') as $k => $v) {
            $this->assertStringNotContainsString('您', $v, $k);
        }
        foreach ($this->csv('es_ES') as $k => $v) {
            if ($k === 'Add %1 more to get free shipping!' || $k === 'Congratulations! You have free shipping.') {
                continue; // shoppers on the storefront: informal
            }
            $this->assertDoesNotMatchRegularExpression('/\b(pulses|pulsa|Descomprímelo|descomprímelo|tienes|puedes|tu|tus)\b/u', $v, $k);
        }
    }

    public function testThePackagesNoteNamesTheRealButtonAndGuide(): void
    {
        $zh = $this->csv('zh_Hans_CN');
        $es = $this->csv('es_ES');
        foreach ($zh as $k => $v) {
            if (strpos($k, 'Upgrade package (') === 0) {
                $this->assertStringContainsString('立即升级（一键）', $v);
            }
        }
        foreach ($es as $k => $v) {
            if (strpos($k, 'Upgrade package (') === 0) {
                $this->assertStringContainsString('Actualizar ahora (un clic)', $v);
            }
            if (strpos($k, 'If the one-click upgrade is not possible') === 0) {
                $this->assertStringNotContainsString('Updating the module', $v);
            }
        }
    }
}
