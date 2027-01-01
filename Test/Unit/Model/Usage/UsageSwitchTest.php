<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model\Usage;

use GetDropFlow\FreeShippingBar\Model\Usage\UsageContext;
use GetDropFlow\FreeShippingBar\Model\Usage\UsageReporter;
use GetDropFlow\FreeShippingBar\Model\Usage\UsageState;
use PHPUnit\Framework\TestCase;

/** web/939: the "Send usage statistics" switch of the free shipping bar (the shared reporter is a generated copy; these tests prove the copy carries the switch). */
class UsageSwitchTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';

    /** @var list<string> */
    private $requests = [];

    private function reporter(bool $enabled): UsageReporter
    {
        $context = new class($enabled) implements UsageContext {
            private $on;
            public function __construct(bool $on) { $this->on = $on; }
            public function enabled(): bool { return $this->on; }
            public function product(): string { return 'shipping-bar'; }
            public function credential(): ?string { return 'site-token'; }
            public function domain(): string { return 'shop.example'; }
            public function baseUrl(): string { return 'https://license.getdropflow.com'; }
            public function pluginVersion(): string { return '1.2.0'; }
            public function magentoVersion(): string { return '2.4.7'; }
            public function phpVersion(): string { return '8.3.6'; }
            public function country(): string { return 'US'; }
            public function locale(): string { return 'en_US'; }
            public function usage(): array { return []; }
        };
        $state = new class implements UsageState {
            public $data = [];
            public function read(): array { return $this->data; }
            public function write(array $state): void { $this->data = $state; }
        };
        return new UsageReporter($context, $state, function ($m, $u): int {
            $this->requests[] = $u;
            return 200;
        }, static function (): int { return 1800000000; }, static function (string $l): void {
        }, static function (int $a, int $b): int { return 0; });
    }

    public function testOnByDefaultInConfigXml(): void
    {
        $xml = simplexml_load_file(self::ROOT . '/etc/config.xml');
        $this->assertSame('1', trim((string) $xml->default->getdropflow_fsb->usage->enabled));
    }

    public function testOnBehavesAsBefore(): void
    {
        $r = $this->reporter(true);
        $r->reportIfDue();
        $this->assertSame(UsageReporter::SENT, $r->reportIfDue());
        $this->assertSame(UsageReporter::SENT, $r->sendUninstall('disconnected by the merchant'));
        $this->assertSame(UsageReporter::SENT, $r->sendUninstall('uninstalled', true));
        $this->assertCount(3, $this->requests);
    }

    public function testOffSendsNothingNotEvenWhenForced(): void
    {
        $r = $this->reporter(false);
        $this->assertSame(UsageReporter::DISABLED, $r->reportIfDue());
        $this->assertSame(UsageReporter::DISABLED, $r->reportIfDue(true));
        $this->assertSame(UsageReporter::DISABLED, $r->sendUninstall('uninstalled', true));
        $this->assertSame([], $this->requests);
        $this->assertSame('Usage statistics are off; nothing is sent.', $r->preview());
    }

    public function testOffTheDisconnectNoticeIsStillSent(): void
    {
        $r = $this->reporter(false);
        $this->assertSame(UsageReporter::SENT, $r->sendUninstall('disconnected by the merchant'));
        $this->assertSame(['https://license.getdropflow.com/v1/usage/uninstall'], $this->requests);
    }

    public function testTheSwitchIsInSystemXmlAndTheTextsAreInEveryLanguage(): void
    {
        $xml = (string) file_get_contents(self::ROOT . '/etc/adminhtml/system.xml');
        $this->assertStringContainsString('<backend_model>GetDropFlow\FreeShippingBar\Model\Config\Backend\UsageSwitch</backend_model>', $xml);
        $this->assertStringContainsString('<label>Send usage statistics</label>', $xml);
        foreach (glob(self::ROOT . '/i18n/*.csv') as $file) {
            $text = (string) file_get_contents($file);
            foreach (['"Send usage statistics",', '"Usage statistics are off; nothing is sent.",'] as $needle) {
                $this->assertStringContainsString($needle, $text, basename($file));
            }
        }
    }

    public function testAuthorizationAndUpgradeCodeNeverLooksAtTheSwitch(): void
    {
        foreach (array_merge(glob(self::ROOT . '/Model/Authorization/*.php'), glob(self::ROOT . '/Model/Upgrade/*.php')) as $file) {
            $code = (string) file_get_contents($file);
            $this->assertStringNotContainsString('usage/enabled', $code, basename($file));
            $this->assertStringNotContainsString('UsageService', $code, basename($file));
        }
    }
}
