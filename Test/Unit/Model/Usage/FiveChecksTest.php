<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model\Usage;

use GetDropFlow\FreeShippingBar\Model\Announcements\AnnouncementsBox;
use GetDropFlow\FreeShippingBar\Model\Announcements\AnnouncementsFeed;
use GetDropFlow\FreeShippingBar\Model\Authorization\SettingsVisibility;
use GetDropFlow\FreeShippingBar\Model\Usage\UsageContext;
use GetDropFlow\FreeShippingBar\Model\Usage\UsagePayload;
use GetDropFlow\FreeShippingBar\Model\Usage\UsageReporter;
use GetDropFlow\FreeShippingBar\Model\Usage\UsageState;
use PHPUnit\Framework\TestCase;

/**
 * web/496: the five standard items of every Magento plugin (docs/PLUGIN-STANDARD-RULES.md in dropshipkit): usage
 * statistics, promo slot, announcements, one-click upgrade, manual + upgrade package. Guards for the three new ones
 * and for the rule that none of it exists in the Marketplace edition.
 */
class FiveChecksTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';

    private function source(string $rel): string
    {
        return (string) file_get_contents(self::ROOT . '/' . $rel);
    }

    /**
     * @return string[]
     */
    private function sharedCopies(): array
    {
        return [
            'Model/Announcements/AnnouncementsFeed.php', 'Model/Announcements/AnnouncementsBox.php',
            'Model/Announcements/SignedResponse.php', 'Model/Usage/UsagePayload.php', 'Model/Usage/UsageReporter.php',
            'Model/Usage/UsageContext.php', 'Model/Usage/UsageState.php',
        ];
    }

    public function testSharedComponentsAreGeneratedCopiesWithThisModulesNamespace(): void
    {
        foreach ($this->sharedCopies() as $rel) {
            $code = $this->source($rel);
            $this->assertStringContainsString('GENERATED COPY of', $code, $rel);
            $this->assertStringNotContainsString('namespace DropshipKit', $code, $rel);
            $this->assertDoesNotMatchRegularExpression('/^use DropshipKit\\\\/m', $code, $rel);
            $this->assertStringContainsString('namespace GetDropFlow\\FreeShippingBar\\Model\\', $code, $rel);
        }
        $this->assertFileExists(self::ROOT . '/build/sync-shared-components.php');
    }

    public function testUsageBodyIsAWhitelistWithNoStoreOrBuyerData(): void
    {
        $context = new class implements UsageContext {
            public function enabled(): bool { return true; }
            public function product(): string { return 'shipping-bar'; }
            public function credential(): ?string { return 'tok'; }
            public function domain(): string { return 'shop.example'; }
            public function baseUrl(): string { return 'https://license.getdropflow.com'; }
            public function pluginVersion(): string { return '1.2.0'; }
            public function magentoVersion(): string { return '2.4.7'; }
            public function phpVersion(): string { return '8.3.6'; }
            public function country(): string { return 'US'; }
            public function locale(): string { return 'en_US'; }
            public function usage(): array { return ['customer.email' => 5, 'core.imported_products' => 7]; }
        };
        $body = UsagePayload::build($context);
        $this->assertSame(['platform', 'plugin_version', 'magento_version', 'php_version', 'country', 'locale', 'usage'], array_keys($body));
        $this->assertSame(['core.imported_products' => 7], $body['usage']);
        $text = UsagePayload::describe($body);
        $this->assertStringNotContainsString('tok', $text);
    }

    public function testCheckInIsSentOnlyWhenAuthorizedAndOnlyOncePerDay(): void
    {
        $sent = [];
        $state = new class implements UsageState {
            public $data = [];
            public function read(): array { return $this->data; }
            public function write(array $state): void { $this->data = $state; }
        };
        $make = function (?string $credential) use (&$sent, $state): UsageReporter {
            $context = new class($credential) implements UsageContext {
                private $c;
                public function __construct($c) { $this->c = $c; }
                public function enabled(): bool { return true; }
            public function product(): string { return 'shipping-bar'; }
                public function credential(): ?string { return $this->c; }
                public function domain(): string { return 'shop.example'; }
                public function baseUrl(): string { return 'https://license.getdropflow.com'; }
                public function pluginVersion(): string { return '1.2.0'; }
                public function magentoVersion(): string { return '2.4.7'; }
                public function phpVersion(): string { return '8.3.6'; }
                public function country(): string { return 'US'; }
                public function locale(): string { return 'en_US'; }
                public function usage(): array { return []; }
            };
            return new UsageReporter($context, $state, function ($m, $u, $h, $b) use (&$sent): int {
                $sent[] = [$m, $u, $h, $b];
                return 200;
            }, static function (): int { return 1800000000; }, static function (string $l): void {
            }, static function (int $a, int $b): int { return 0; });
        };
        $this->assertSame(UsageReporter::NOT_AUTHORIZED, $make(null)->reportIfDue());
        $this->assertSame([], $sent);
        $reporter = $make('site-token');
        $this->assertSame(UsageReporter::NOT_DUE, $reporter->reportIfDue()); // first call only picks the moment
        $this->assertSame(UsageReporter::SENT, $reporter->reportIfDue());
        $this->assertSame(UsageReporter::NOT_DUE, $reporter->reportIfDue());
        $this->assertCount(1, $sent);
        $this->assertSame('https://license.getdropflow.com/v1/usage/report', $sent[0][1]);
        $this->assertSame('site-token', $sent[0][2]['X-License-Key']);
        $this->assertStringContainsString('"product":"shipping-bar"', $sent[0][3]);
        $this->assertStringNotContainsString('site-token', $sent[0][3]);
        $this->assertStringContainsString('plugin_version: 1.2.0', $reporter->preview());
        $this->assertSame('', $make(null)->preview());
    }

    public function testAnnouncementsFeedAcceptsASignedAnswerAndRefusesAForgedOne(): void
    {
        if (!function_exists('sodium_crypto_sign_keypair')) {
            $this->markTestSkipped('sodium missing');
        }
        $pair = sodium_crypto_sign_keypair();
        $public = base64_encode(sodium_crypto_sign_publickey($pair));
        $now = new \DateTimeImmutable('2026-12-09T12:00:00Z');
        $body = (string) json_encode([
            'issued_at' => '2026-12-09T11:00:00Z',
            'announcements' => [
                ['id' => 1, 'title' => 'News', 'url' => 'https://getdropflow.com/n', 'published_at' => '2026-12-01T00:00:00Z', 'kind' => 'news'],
                ['id' => 2, 'title' => 'Promo', 'url' => 'https://getdropflow.com/p', 'published_at' => '2026-12-01T00:00:00Z', 'kind' => 'promo',
                    'body' => 'Try it', 'button_label' => 'Open', 'image_url' => 'https://evil.example/x.png', 'dismissible' => true],
            ],
        ]);
        $signature = base64_encode(sodium_crypto_sign_detached($body, sodium_crypto_sign_secretkey($pair)));
        $items = AnnouncementsFeed::parse($body, $signature, $public, $now);
        $this->assertCount(2, $items);
        $this->assertNull($items[1]['image'], 'an image from a foreign host is dropped');
        $this->assertNull(AnnouncementsFeed::parse($body . ' ', $signature, $public, $now));
        $html = AnnouncementsBox::render('en', $items, 'gdffsbann');
        $this->assertStringContainsString('Announcements', $html);
        $this->assertStringContainsString('From GetDropFlow', $html);
        $this->assertSame('', AnnouncementsBox::render('en', [], 'gdffsbann'));
        $this->assertSame('es', AnnouncementsFeed::langFor('es_ES'));
        $this->assertSame('zh', AnnouncementsFeed::langFor('zh_Hans_CN'));
        $this->assertSame('en', AnnouncementsFeed::langFor('de_DE'));
    }

    public function testSettingsPageGroupsAndCardsAreWired(): void
    {
        $xml = $this->source('etc/adminhtml/system.xml');
        foreach (['AnnouncementsCard', 'UsageCard', 'PackagesCard', 'UpgradeCard', 'MoreTools'] as $block) {
            $this->assertStringContainsString('Block\\Adminhtml\\System\\Config\\' . $block, $xml, $block);
        }
        // every new group sits inside a direct-edition-only marker (the Marketplace edition has none of it)
        foreach (['announcements', 'usage'] as $id) {
            $this->assertMatchesRegularExpression('/CHANNEL:direct-begin -->\s*<group id="' . $id . '".*?CHANNEL:direct-end/s', $xml, $id);
        }
        $this->assertMatchesRegularExpression('/id="upgrade".*?PackagesCard.*?<\/group>\s*<!-- CHANNEL:direct-end/s', $xml);
        $v = new SettingsVisibility();
        $this->assertTrue($v->isVisible('getdropflow_fsb/announcements', true));
        $this->assertFalse($v->isVisible('getdropflow_fsb/usage', true), 'usage statistics are for authorized stores');
        $this->assertTrue($v->isVisible('getdropflow_fsb/usage', false));
        $this->assertStringContainsString('ReportUsage', $this->source('etc/crontab.xml'));
    }

    public function testDisconnectSendsTheNoticeBeforeTheCredentialIsRemoved(): void
    {
        $run = $this->source('Controller/Adminhtml/Authorize/Run.php');
        $this->assertMatchesRegularExpression('/noticeLeaving\([^;]*;[^;]*\n\s*\$this->store->forget\(\)/', $run);
        $this->assertStringContainsString("case 'usage':", $run);
    }

    public function testNothingOfItIsInTheMarketplaceEdition(): void
    {
        $script = $this->source('build/package.sh');
        foreach (['Model/Announcements', 'Model/Usage', 'AnnouncementsCard.php', 'UsageCard.php', 'PackagesCard.php', 'usage-card.js'] as $part) {
            $this->assertStringContainsString($part, $script, $part);
        }
        $this->assertStringContainsString('Announcements\\\\\\\\|Usage\\\\\\\\', $script, 'the scan must catch a leftover');
    }

    public function testEveryReleaseShipsAManualAndAnUpgradePackage(): void
    {
        $script = $this->source('build/release-assets.sh');
        $this->assertStringContainsString('-direct.zip', $script);
        $this->assertStringContainsString('-upgrade.zip', $script);
        $this->assertFileExists(self::ROOT . '/build/release-notes.' . json_decode($this->source('composer.json'))->version . '.json');
    }

    public function testEveryNewTextIsTranslatedInEnglishSpanishAndChinese(): void
    {
        $sentences = [];
        foreach (['UsageCard', 'PackagesCard'] as $block) {
            preg_match_all("/__\('((?:[^'\\\\]|\\\\.)*)'\)/", $this->source('Block/Adminhtml/System/Config/' . $block . '.php'), $m);
            foreach ($m[1] as $s) {
                $sentences[] = str_replace("\\'", "'", $s);
            }
        }
        $catalog = (new \GetDropFlow\FreeShippingBar\Model\MoreTools\Catalog())->getItems();
        foreach (array_slice($catalog, 1) as $item) { // the first entry (GetDropFlow) is older and already tested
            $sentences[] = $item['description'];
        }
        $this->assertGreaterThan(10, count($sentences));
        foreach (['en_US', 'es_ES', 'zh_Hans_CN'] as $locale) {
            $have = [];
            foreach (file(self::ROOT . '/i18n/' . $locale . '.csv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $cols = str_getcsv($line, ',', '"', '');
                if (count($cols) >= 2 && $cols[1] !== '') {
                    $have[$cols[0]] = $cols[1];
                }
            }
            foreach (array_merge($sentences, ['Announcements', 'Usage statistics']) as $s) {
                $this->assertArrayHasKey($s, $have, $locale . ' misses: ' . substr($s, 0, 60));
                if ($locale !== 'en_US') {
                    $this->assertNotSame($s, $have[$s], $locale . ' is untranslated: ' . substr($s, 0, 60));
                }
            }
        }
    }

    /** web/1003: the Usage statistics card is shown only to an authorized store (nothing is sent otherwise); the
     * upgrade note in Chinese calls the bar "免运费条", never the ambiguous "提示条". */
    public function testUsageCardOnlyForAuthorizedStoreAndUpgradeNoteWording(): void
    {
        $card = $this->source('Block/Adminhtml/System/Config/UsageCard.php');
        $this->assertMatchesRegularExpression('/if \(\$preview === \'\'\) \{\s*return \'\';/', $card);
        $this->assertStringContainsString('CardFallback::html()', $card);
        foreach (['docs/user-guide/UPGRADE-DOWNLOAD-EDITION.zh.md', 'docs/user-guide/客户教程.zh.md'] as $f) {
            $this->assertStringContainsString('模块和免运费条', $this->source($f), $f);
            $this->assertStringNotContainsString('模块和提示条', $this->source($f), $f);
        }
        $this->assertStringNotContainsString('提示条', $this->source('build/release-notes.1.2.0.json'));
    }
}
