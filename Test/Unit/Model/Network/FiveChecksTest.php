<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model\Network;

use GetDropFlow\FreeShippingBar\Model\Network\Usage\UsageContext;
use GetDropFlow\FreeShippingBar\Model\Network\Usage\UsagePayload;
use GetDropFlow\FreeShippingBar\Model\Network\Usage\UsageReporter;
use GetDropFlow\FreeShippingBar\Model\Network\Usage\UsageState;
use PHPUnit\Framework\TestCase;

/**
 * web/496: the five standard checks of a GetDropFlow plugin (usage statistics, promo slot, announcements, one-click
 * upgrade, manual + upgrade package). Guards: the new cards exist, are download-edition only, are fully translated,
 * and the usage check-in sends only the allowed fields.
 */
class FiveChecksTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';
    private const BLOCKS = ['NewsCard', 'InviteCard', 'UsageCard'];

    private function read(string $rel): string
    {
        return (string) file_get_contents(self::ROOT . '/' . $rel);
    }

    public function testTheNewGroupsAreInsideTheDirectOnlyMarkers(): void
    {
        $xml = $this->read('etc/adminhtml/system.xml');
        foreach (['news', 'invite', 'usage'] as $id) {
            $this->assertMatchesRegularExpression(
                '/CHANNEL:direct-begin -->(?:(?!CHANNEL:direct-end).)*<group id="' . $id . '".*?<\/group>(?:(?!CHANNEL:direct-begin).)*?<!-- CHANNEL:direct-end/s',
                $xml,
                'group ' . $id
            );
        }
        foreach (self::BLOCKS as $b) {
            $this->assertStringContainsString('Block\\Adminhtml\\System\\Config\\' . $b, $xml, $b);
        }
    }

    public function testThePackageScriptRemovesTheNewFilesFromTheMarketplaceEdition(): void
    {
        $script = $this->read('build/package.sh');
        $this->assertStringContainsString('"$MOD/Model/Network"', $script);
        foreach (self::BLOCKS as $b) {
            $this->assertStringContainsString('Block/Adminhtml/System/Config/' . $b . '.php', $script, $b);
        }
    }

    public function testTheUsageJobIsScheduledAndNeverRunsOnAPage(): void
    {
        $this->assertStringContainsString('Cron\\UsageReport', $this->read('etc/crontab.xml'));
        $card = $this->read('Block/Adminhtml/System/Config/UsageCard.php');
        $this->assertStringNotContainsString('reportIfDue', $card, 'opening the page must send nothing');
        $this->assertStringContainsString('preview()', $card);
    }

    public function testDisconnectTellsTheWebsiteBeforeTheCredentialIsRemoved(): void
    {
        $run = $this->read('Controller/Adminhtml/Authorize/Run.php');
        $notice = strpos($run, 'noticeLeaving');
        $forget = strpos($run, '$this->store->forget()');
        $this->assertNotFalse($notice);
        $this->assertNotFalse($forget);
        $this->assertLessThan($forget, $notice);
    }

    public function testTheUpdatesGroupExplainsBothPackages(): void
    {
        $xml = $this->read('etc/adminhtml/system.xml');
        $this->assertMatchesRegularExpression('/<group id="upgrade" translate="label comment"/', $xml);
        $this->assertStringContainsString('manual-install package', $xml);
        $this->assertStringContainsString('upgrade package', $xml);
        $this->assertStringContainsString('Upgrade now', $this->read('Block/Adminhtml/System/Config/UpgradeCard.php'));
        $this->assertFileExists(self::ROOT . '/view/adminhtml/web/js/upgrade-card.js');
    }

    /**
     * @dataProvider locales
     */
    public function testEveryNewTextIsTranslated(string $locale): void
    {
        $texts = [];
        foreach (self::BLOCKS as $b) {
            preg_match_all('/__\(\s*(["\'])((?:\\\\.|(?!\1).)*)\1\s*\)/s', $this->read('Block/Adminhtml/System/Config/' . $b . '.php'), $m);
            foreach ($m[2] as $s) {
                $texts[] = stripcslashes($s);
            }
        }
        $xml = $this->read('etc/adminhtml/system.xml');
        foreach (['news', 'invite', 'usage'] as $id) {
            preg_match('/<group id="' . $id . '".*?<label>(.*?)<\/label>/s', $xml, $l);
            $texts[] = $l[1];
        }
        preg_match('/<group id="upgrade".*?<comment><!\[CDATA\[(.*?)\]\]><\/comment>/s', $xml, $c);
        $texts[] = $c[1];
        $this->assertGreaterThan(9, count($texts));
        $rows = [];
        foreach (file(self::ROOT . '/i18n/' . $locale . '.csv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $cols = str_getcsv($line, ',', '"', '');
            if (count($cols) >= 2) {
                $rows[$cols[0]] = $cols[1];
            }
        }
        foreach ($texts as $text) {
            $this->assertArrayHasKey($text, $rows, $locale . ' misses: ' . $text);
            $this->assertNotSame('', $rows[$text], $locale . ': ' . $text);
            if ($locale !== 'en_US') {
                $this->assertNotSame($text, $rows[$text], $locale . ' left in English: ' . $text);
            }
        }
    }

    /**
     * @return array<string,array<int,string>>
     */
    public function locales(): array
    {
        return ['en' => ['en_US'], 'es' => ['es_ES'], 'zh' => ['zh_Hans_CN']];
    }

    public function testTheSharedCopiesOnlyChangeTheirNamespace(): void
    {
        foreach (['Usage/UsageReporter', 'Usage/UsagePayload', 'Announcements/AnnouncementsFeed', 'Referral/ReferralBox', 'Referral/ReferralClient'] as $f) {
            $text = $this->read('Model/Network/' . $f . '.php');
            $this->assertStringContainsString('namespace GetDropFlow\\FreeShippingBar\\Model\\Network\\', $text, $f);
            $this->assertStringContainsString('// COPY of dropshipkit src/', $text, $f);
            $this->assertStringNotContainsString('namespace DropshipKit', $text, $f);
        }
    }

    public function testTheNetworkCodeOnlyTalksToTheLicenseServerThroughTheOneTransport(): void
    {
        foreach (['PageCards', 'UsageService'] as $f) {
            $text = $this->read('Model/Network/' . $f . '.php');
            $this->assertStringNotContainsString('curl_', $text, $f);
            $this->assertStringContainsString('Transport', $text, $f);
        }
        $this->assertStringContainsString('ServerKey::BASE_URL', $this->read('Model/Network/PageCards.php'));
    }

    public function testTheCheckInHoldsOnlyTheAllowedFieldsAndNoNumbers(): void
    {
        $body = UsagePayload::build($this->context('s3cret-token'));
        $this->assertSame(['country', 'locale', 'magento_version', 'php_version', 'platform', 'plugin_version'], $this->sorted(array_keys($body)));
        $text = UsagePayload::describe($body + ['domain' => 'shop.example.com']);
        $this->assertStringNotContainsString('s3cret-token', $text);
        $this->assertStringContainsString('plugin_version: 1.2.0', $text);
    }

    public function testNothingIsSentWithoutACredentialAndTheReportGoesOutOnce(): void
    {
        $sent = [];
        $state = $this->state();
        $now = 1000000;
        $send = static function (string $m, string $u, array $h, string $b) use (&$sent): int {
            $sent[] = [$m, $u, $h, $b];
            return 200;
        };
        $none = new UsageReporter($this->context(null), $state, $send, static function () use (&$now): int {
            return $now;
        }, static function (string $l): void {
        }, static function (int $a, int $b): int {
            return 0;
        });
        $this->assertSame(UsageReporter::NOT_AUTHORIZED, $none->reportIfDue());
        $this->assertSame('', $none->preview());
        $this->assertSame([], $sent);

        $r = new UsageReporter($this->context('tok'), $state, $send, static function () use (&$now): int {
            return $now;
        }, static function (string $l): void {
        }, static function (int $a, int $b): int {
            return 0;
        });
        $this->assertSame(UsageReporter::NOT_DUE, $r->reportIfDue()); // the stagger only sets the moment
        $now += 1;
        $this->assertSame(UsageReporter::SENT, $r->reportIfDue());
        $this->assertCount(1, $sent);
        $this->assertSame('https://license.getdropflow.com/v1/usage/report', $sent[0][1]);
        $this->assertSame('tok', $sent[0][2]['X-License-Key']);
        $this->assertStringNotContainsString('tok', $sent[0][3]);
        $this->assertSame('shipping-bar', json_decode($sent[0][3], true)['product']);
        $this->assertSame(UsageReporter::NOT_DUE, $r->reportIfDue()); // once a day
    }

    /**
     * @param array<int,string> $a
     * @return array<int,string>
     */
    private function sorted(array $a): array
    {
        sort($a);
        return $a;
    }

    private function state(): UsageState
    {
        return new class implements UsageState {
            /** @var array */
            private $data = [];

            public function read(): array
            {
                return $this->data;
            }

            public function write(array $state): void
            {
                $this->data = $state;
            }
        };
    }

    private function context(?string $credential): UsageContext
    {
        return new class ($credential) implements UsageContext {
            /** @var string|null */
            private $credential;

            public function __construct(?string $credential)
            {
                $this->credential = $credential;
            }

            public function product(): string
            {
                return 'shipping-bar';
            }

            public function credential(): ?string
            {
                return $this->credential;
            }

            public function domain(): string
            {
                return 'shop.example.com';
            }

            public function baseUrl(): string
            {
                return 'https://license.getdropflow.com';
            }

            public function pluginVersion(): string
            {
                return '1.2.0';
            }

            public function magentoVersion(): string
            {
                return '2.4.7';
            }

            public function phpVersion(): string
            {
                return '8.3.1';
            }

            public function country(): string
            {
                return 'us';
            }

            public function locale(): string
            {
                return 'en_US';
            }

            public function usage(): array
            {
                return ['customers.email' => 5];
            }
        };
    }
}
