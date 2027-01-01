<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model\Upgrade;

use GetDropFlow\FreeShippingBar\Model\Upgrade\ChangesShop;
use GetDropFlow\FreeShippingBar\Model\Upgrade\CommandRunner;
use GetDropFlow\FreeShippingBar\Model\Upgrade\HttpClient;
use GetDropFlow\FreeShippingBar\Model\Upgrade\PackageInspector;
use GetDropFlow\FreeShippingBar\Model\Upgrade\Preflight;
use GetDropFlow\FreeShippingBar\Model\Upgrade\ReleaseManifest;
use GetDropFlow\FreeShippingBar\Model\Upgrade\ReleaseManifestParser;
use GetDropFlow\FreeShippingBar\Model\Upgrade\ReleaseSource;
use GetDropFlow\FreeShippingBar\Model\Upgrade\Step\Files;
use GetDropFlow\FreeShippingBar\Model\Upgrade\UpgradeRejected;
use GetDropFlow\FreeShippingBar\Model\Upgrade\UpgradeRunner;
use GetDropFlow\FreeShippingBar\Model\Upgrade\UpgradeService;
use GetDropFlow\FreeShippingBar\Model\Upgrade\UpgradeStatus;
use GetDropFlow\FreeShippingBar\Model\Upgrade\UpgradeStep;
use PHPUnit\Framework\TestCase;

/**
 * The upgrade engine without Magento: fake web, fake bin/magento, real files in a temp folder.
 */
class UpgradeEngineTest extends TestCase
{
    private const PREFIX = ReleaseManifest::DEFAULT_URL_PREFIX;

    /** @var string */
    private $dir;
    /** @var string */
    private $secret;
    /** @var string */
    private $public;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/fsb-engine-' . bin2hex(random_bytes(4));
        mkdir($this->dir . '/app/code/GetDropFlow/FreeShippingBar/etc', 0775, true);
        file_put_contents($this->dir . '/app/code/GetDropFlow/FreeShippingBar/etc/module.xml', '<config/>');
        file_put_contents($this->dir . '/app/code/GetDropFlow/FreeShippingBar/composer.json', '{"version":"1.0.0"}');
        $pair = sodium_crypto_sign_keypair();
        $this->secret = sodium_crypto_sign_secretkey($pair);
        $this->public = base64_encode(sodium_crypto_sign_publickey($pair));
    }

    protected function tearDown(): void
    {
        Files::removeTree($this->dir);
    }

    private function zipFor(string $version, string $name = 'v.zip'): string
    {
        $path = $this->dir . '/' . $name;
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE);
        $zip->addFromString('FreeShippingBar/etc/module.xml', '<config/>');
        $zip->addFromString('FreeShippingBar/composer.json', '{"version":"' . $version . '"}');
        $zip->close();
        return $path;
    }

    private function signedManifest(
        string $zip,
        string $version,
        ?string $minFrom = null,
        ?string $sha256 = null
    ): string {
        $data = [
            'format' => 1, 'version' => $version, 'url' => self::PREFIX . 'v' . $version . '/x.zip',
            'sha256' => $sha256 ?? hash_file('sha256', $zip), 'bytes' => (int) filesize($zip), 'notes' => ['en' => 'n'],
        ];
        if ($minFrom !== null) {
            $data['min_from'] = $minFrom;
        }
        $data['signature'] = base64_encode(sodium_crypto_sign_detached(
            (new ReleaseManifestParser())->canonical($data),
            $this->secret
        ));
        return (string) json_encode($data, JSON_UNESCAPED_SLASHES);
    }

    private function fakeHttp(string $zip, string $manifestJson, int &$calls): HttpClient
    {
        return new class ($zip, $manifestJson, $calls) implements HttpClient {
            private $zip;
            private $manifest;
            private $calls;

            public function __construct(string $zip, string $manifest, &$calls)
            {
                $this->zip = $zip;
                $this->manifest = $manifest;
                $this->calls = &$calls;
            }

            public function getText(string $url, int $maxBytes): string
            {
                $this->calls++;
                if (strpos($url, 'api.github.com') !== false) {
                    return (string) json_encode(['assets' => [
                        ['name' => 'x.zip', 'browser_download_url' => 'https://example.invalid/x.zip'],
                        ['name' => 'manifest.json', 'browser_download_url' => 'https://github.com/m.json'],
                    ]]);
                }
                return $this->manifest;
            }

            public function download(string $url, string $destination, int $maxBytes): void
            {
                $this->calls++;
                copy($this->zip, $destination);
            }
        };
    }

    private function fakeCommands(?string $failOnce = null): object
    {
        return new class ($failOnce) implements CommandRunner {
            public $log = [];
            public $maintenanceOn = false;
            private $failOnce;

            public function __construct(?string $failOnce)
            {
                $this->failOnce = $failOnce;
            }

            public function magento(array $arguments): string
            {
                $this->log[] = implode(' ', $arguments);
                if ($this->failOnce !== null && $arguments[0] === $this->failOnce) {
                    $this->failOnce = null;
                    throw new UpgradeRejected('COMMAND_FAILED', 'boom');
                }
                if ($arguments[0] === 'maintenance:status') {
                    return $this->maintenanceOn ? 'Status: maintenance mode is active.' : 'Status: maintenance mode is not active.';
                }
                return $arguments[0] === 'module:status' ? 'Module is enabled' : '';
            }
        };
    }

    private function service(HttpClient $http, CommandRunner $commands, string $version = '1.0.0'): UpgradeService
    {
        $parser = new ReleaseManifestParser();
        $service = new UpgradeService(
            $this->dir . '/var/work',
            $this->dir . '/app/code/GetDropFlow/FreeShippingBar',
            new UpgradeStatus($this->dir . '/var/work/status.json'),
            $commands,
            $http,
            new PackageInspector(),
            $parser,
            new ReleaseSource($http, $parser),
            new Preflight($parser),
            $this->public,
            $version,
            true,
            ['en_US', 'es_ES'],
            \GetDropFlow\FreeShippingBar\Model\Upgrade\ReleaseManifest::LATEST_RELEASE_API,
            [\GetDropFlow\FreeShippingBar\Model\Upgrade\ReleaseManifest::DEFAULT_URL_PREFIX],
            $this->dir
        );
        $service->setRebuildRetryDelay(0);
        return $service;
    }

    private function installedVersion(): string
    {
        $c = json_decode((string) file_get_contents(
            $this->dir . '/app/code/GetDropFlow/FreeShippingBar/composer.json'
        ), true);
        return $c['version'];
    }

    public function testFullUpgradeSucceeds(): void
    {
        $zip = $this->zipFor('1.0.1');
        $calls = 0;
        $commands = $this->fakeCommands();
        $service = $this->service($this->fakeHttp($zip, $this->signedManifest($zip, '1.0.1'), $calls), $commands);
        $check = $service->check(true);
        $this->assertTrue($check['newer']);
        $this->assertSame('done', $service->execute($check['manifest']));
        $this->assertSame('1.0.1', $this->installedVersion());
        $this->assertSame(['maintenance:status', 'maintenance:enable'], array_slice($commands->log, 0, 2));
        $this->assertContains('setup:di:compile', $commands->log);
        $this->assertContains('setup:static-content:deploy -f en_US es_ES', $commands->log);
        $this->assertSame('maintenance:disable', end($commands->log));
        $this->assertFileDoesNotExist($this->dir . '/var/work/maintenance-by-upgrade');
        $this->assertDirectoryDoesNotExist($service->backupDir());
        $this->assertSame('done', (new UpgradeStatus($this->dir . '/var/work/status.json'))->read()['state']);
    }

    /** web/992 N983-1: an older deployed file is never replaced by static-content:deploy -f, so the module's static folders go first. */
    public function testUpgradeDeletesOnlyThisModulesOldStaticFiles(): void
    {
        $mine = [
            '/pub/static/adminhtml/Magento/backend/en_US/GetDropFlow_FreeShippingBar/js/upgrade-card-v120.js',
            '/pub/static/frontend/Magento/luma/es_ES/GetDropFlow_FreeShippingBar/js/view/bar-v120.js',
            '/var/view_preprocessed/pub/static/adminhtml/Magento/backend/en_US/GetDropFlow_FreeShippingBar/js/x.js',
        ];
        $others = [
            '/pub/static/adminhtml/Magento/backend/en_US/GetDropFlow_FreeShippingBarHyva/js/keep.js',
            '/pub/static/adminhtml/Magento/backend/en_US/GetDropFlow_Other/js/keep.js',
            '/pub/static/frontend/Magento/luma/en_US/Magento_Theme/js/keep.js',
            '/pub/static/version1/keep.txt',
        ];
        foreach (array_merge($mine, $others) as $file) {
            mkdir(dirname($this->dir . $file), 0775, true);
            file_put_contents($this->dir . $file, 'old');
        }
        $zip = $this->zipFor('1.0.1');
        $calls = 0;
        $commands = $this->fakeCommands();
        $service = $this->service($this->fakeHttp($zip, $this->signedManifest($zip, '1.0.1'), $calls), $commands);
        $this->assertSame('done', $service->execute($service->check(true)['manifest']));
        foreach ($mine as $file) {
            $this->assertFileDoesNotExist($this->dir . $file, $file);
            $this->assertDirectoryDoesNotExist(dirname($this->dir . $file));
        }
        foreach ($others as $file) {
            $this->assertFileExists($this->dir . $file, $file);
        }
    }

    public function testStaticFilesAreClearedBeforeTheDeployCommand(): void
    {
        $file = $this->dir . '/pub/static/adminhtml/Magento/backend/en_US/GetDropFlow_FreeShippingBar/js/a.js';
        mkdir(dirname($file), 0775, true);
        file_put_contents($file, 'old');
        $zip = $this->zipFor('1.0.1');
        $calls = 0;
        $seen = [];
        $commands = new class ($file, $seen) implements CommandRunner {
            public $log = [];
            private $file;
            private $seen;

            public function __construct($file, &$seen)
            {
                $this->file = $file;
                $this->seen = &$seen;
            }

            public function magento(array $arguments): string
            {
                $this->seen[] = [implode(' ', $arguments), is_file($this->file)];
                if ($arguments[0] === 'maintenance:status') {
                    return 'Status: maintenance mode is not active.';
                }
                return $arguments[0] === 'module:status' ? 'Module is enabled' : '';
            }
        };
        $service = $this->service($this->fakeHttp($zip, $this->signedManifest($zip, '1.0.1'), $calls), $commands);
        $service->execute($service->check(true)['manifest']);
        $deploy = array_values(array_filter($seen, static function (array $s): bool {
            return strpos($s[0], 'setup:static-content:deploy') === 0;
        }));
        $this->assertNotEmpty($deploy);
        $this->assertFalse($deploy[0][1], 'the old static file must already be gone when the deploy starts');
    }

    /** web/992 N983-4: the result of an earlier upgrade must not hide "Upgrade now" for a newer release. */
    public function testOldFinishedStatusDoesNotHideANewerRelease(): void
    {
        $calls = 0;
        $service = $this->service($this->fakeHttp('x', '{}', $calls), $this->fakeCommands());
        $status = new UpgradeStatus($this->dir . '/var/work/status.json');
        $status->write(UpgradeStatus::DONE, 0, 0, '', 'ok', ['from' => '0.9.0', 'to' => '1.0.0']);
        $this->assertSame('done', $service->statusSummary()['state'], 'no newer release known: result stays');
        $this->assertSame('done', $service->statusSummary('1.0.0')['state'], 'same version is not newer: result stays');
        $this->assertSame('idle', $service->statusSummary('1.0.1')['state'], 'newer release: old "done" is forgotten');
        $this->assertFileDoesNotExist($this->dir . '/var/work/status.json');
        // failed / rolled back: kept for the same release, forgotten for a newer one
        $status->write(UpgradeStatus::ROLLED_BACK, 0, 0, '', 'back', ['to' => '1.0.1']);
        $this->assertSame('rolled_back', $service->statusSummary('1.0.1')['state']);
        $this->assertSame('idle', $service->statusSummary('1.0.2')['state']);
        $status->write(UpgradeStatus::FAILED, 0, 0, '', 'no', ['to' => '1.0.1']);
        $this->assertSame('failed', $service->statusSummary('1.0.1')['state']);
        // a running upgrade is never touched; needs_manual stays visible
        $status->write(UpgradeStatus::RUNNING, 1, 3, 'x');
        $this->assertSame('running', $service->statusSummary('1.0.5')['state']);
        $status->write(UpgradeStatus::NEEDS_MANUAL, 0, 0, '', 'help');
        $this->assertSame('needs_manual', $service->statusSummary('1.0.5')['state']);
    }

    /** web/1001 N992-5: a manual install over a one-click upgrade must not leave the old "Done" note behind. */
    public function testResultOfAnotherVersionIsIgnored(): void
    {
        $calls = 0;
        $file = $this->dir . '/var/work/status.json';
        $status = new UpgradeStatus($file);
        // installed 1.2.0 (manual install); the status still says "done, upgraded to 1.1.0"
        $service = $this->service($this->fakeHttp('x', '{}', $calls), $this->fakeCommands(), '1.2.0');
        $status->write(UpgradeStatus::DONE, 0, 0, '', 'ok', ['from' => '1.0.0', 'to' => '1.1.0']);
        $this->assertSame('idle', $service->statusSummary()['state'], 'installed != target: old result ignored');
        $this->assertFileDoesNotExist($file);
        // the same with a newer release known
        $status->write(UpgradeStatus::DONE, 0, 0, '', 'ok', ['to' => '1.1.0']);
        $this->assertSame('idle', $service->statusSummary('1.3.0')['state']);
        // done for exactly the installed version stays (right after a one-click upgrade)
        $status->write(UpgradeStatus::DONE, 0, 0, '', 'ok', ['to' => '1.2.0']);
        $this->assertSame('done', $service->statusSummary()['state']);
        // failed / rolled back: ignored once the installed version reached or passed the wanted one
        $status->write(UpgradeStatus::ROLLED_BACK, 0, 0, '', 'back', ['to' => '1.2.0']);
        $this->assertSame('idle', $service->statusSummary()['state'], 'wanted version is installed now');
        $status->write(UpgradeStatus::FAILED, 0, 0, '', 'no', ['to' => '1.1.0']);
        $this->assertSame('idle', $service->statusSummary()['state'], 'installed is newer than the wanted version');
        // ...but kept while the wanted version is still not installed
        $status->write(UpgradeStatus::ROLLED_BACK, 0, 0, '', 'back', ['to' => '1.3.0']);
        $this->assertSame('rolled_back', $service->statusSummary()['state']);
        // running / needs_manual / a status without a version are never touched
        $status->write(UpgradeStatus::RUNNING, 1, 3, 'x', '', ['to' => '1.1.0']);
        $this->assertSame('running', $service->statusSummary()['state']);
        $status->write(UpgradeStatus::NEEDS_MANUAL, 0, 0, '', 'help', ['to' => '1.1.0']);
        $this->assertSame('needs_manual', $service->statusSummary()['state']);
        $status->write(UpgradeStatus::DONE, 0, 0, '', 'ok');
        $this->assertSame('done', $service->statusSummary()['state']);
    }

    public function testFailureAfterTheSwapPutsTheOldVersionBack(): void
    {
        $zip = $this->zipFor('1.0.1');
        $calls = 0;
        $commands = $this->fakeCommands('setup:upgrade');
        $service = $this->service($this->fakeHttp($zip, $this->signedManifest($zip, '1.0.1'), $calls), $commands);
        $manifest = $service->check(true)['manifest'];
        $this->assertSame('rolled_back', $service->execute($manifest));
        $this->assertSame('1.0.0', $this->installedVersion(), 'old code must be back');
        $this->assertSame('maintenance:disable', end($commands->log));
        $this->assertSame(2, count(array_keys($commands->log, 'setup:upgrade --keep-generated')), 'rebuilt on old code');
        $state = (new UpgradeStatus($this->dir . '/var/work/status.json'))->read();
        $this->assertSame('rolled_back', $state['state']);
        $this->assertSame('COMMAND_FAILED', $state['reason']);
    }

    public function testMaintenanceModeSwitchedOnByTheOwnerIsLeftOn(): void
    {
        $zip = $this->zipFor('1.0.1');
        $calls = 0;
        $commands = $this->fakeCommands();
        $commands->maintenanceOn = true;
        $service = $this->service($this->fakeHttp($zip, $this->signedManifest($zip, '1.0.1'), $calls), $commands);
        $this->assertSame('done', $service->execute($service->check(true)['manifest']));
        $this->assertNotContains('maintenance:enable', $commands->log);
        $this->assertNotContains('maintenance:disable', $commands->log);
    }

    public function testFailedVerifyAlsoRollsBack(): void
    {
        $zip = $this->zipFor('1.0.1');
        $calls = 0;
        $commands = $this->fakeCommands('module:status');
        $service = $this->service($this->fakeHttp($zip, $this->signedManifest($zip, '1.0.1'), $calls), $commands);
        $this->assertSame('rolled_back', $service->execute($service->check(true)['manifest']));
        $this->assertSame('1.0.0', $this->installedVersion());
    }

    public function testTamperedDownloadChangesNothing(): void
    {
        $good = $this->zipFor('1.0.1');
        $manifest = $this->signedManifest($good, '1.0.1');
        $evil = $this->zipFor('1.0.1', 'evil.zip');
        $z = new \ZipArchive();
        $z->open($evil);
        $z->addFromString('FreeShippingBar/extra.php', '<?php evil();');
        $z->close();
        $calls = 0;
        $commands = $this->fakeCommands();
        $service = $this->service($this->fakeHttp($evil, $manifest, $calls), $commands);
        $this->assertSame('failed', $service->execute($service->check(true)['manifest']));
        $this->assertSame('1.0.0', $this->installedVersion());
        $this->assertNotContains('maintenance:enable', $commands->log, 'nothing is touched before the download is OK');
        $this->assertSame([], $commands->log, 'nothing changed, so nothing is rebuilt either');
    }

    public function testCheckUsesTheCacheAndTheTenMinutePause(): void
    {
        $zip = $this->zipFor('1.0.1');
        $calls = 0;
        $service = $this->service(
            $this->fakeHttp($zip, $this->signedManifest($zip, '1.0.1'), $calls),
            $this->fakeCommands()
        );
        $service->check(false, 1000);
        $this->assertSame(2, $calls, 'API + manifest');
        $service->check(false, 1000 + 3600);
        $service->check(true, 1000 + 599);
        $this->assertSame(2, $calls, 'cache, and a forced check inside 10 minutes does not hit the network');
        $service->check(true, 1000 + 601);
        $this->assertSame(4, $calls);
        $service->check(false, 1000 + 601 + UpgradeService::CACHE_SECONDS + 1);
        $this->assertSame(6, $calls);
    }

    public function testCheckWithoutPublicKeyStaysOff(): void
    {
        $calls = 0;
        $parser = new ReleaseManifestParser();
        $http = $this->fakeHttp($this->zipFor('1.0.1'), '{}', $calls);
        $service = new UpgradeService(
            $this->dir . '/var/work',
            $this->dir . '/m',
            new UpgradeStatus($this->dir . '/s.json'),
            $this->fakeCommands(),
            $http,
            new PackageInspector(),
            $parser,
            new ReleaseSource($http, $parser),
            new Preflight($parser),
            '',
            '1.0.0',
            false,
            []
        );
        $result = $service->check(true);
        $this->assertSame('NO_PUBLIC_KEY', $result['error']);
        $this->assertSame(0, $calls, 'no network access without a key');
    }

    public function testForeignSignatureIsRefused(): void
    {
        $zip = $this->zipFor('1.0.1');
        $other = base64_encode(sodium_crypto_sign_publickey(sodium_crypto_sign_keypair()));
        $calls = 0;
        $http = $this->fakeHttp($zip, $this->signedManifest($zip, '1.0.1'), $calls);
        $this->expectException(UpgradeRejected::class);
        (new ReleaseSource($http, new ReleaseManifestParser()))->latest($other);
    }

    public function testRecoverAfterAKilledUpgrade(): void
    {
        $zip = $this->zipFor('1.0.1');
        $calls = 0;
        $commands = $this->fakeCommands();
        $service = $this->service($this->fakeHttp($zip, $this->signedManifest($zip, '1.0.1'), $calls), $commands);
        $steps = $service->steps($service->check(true)['manifest']);
        foreach (array_slice($steps, 0, 4) as $step) { // killed right after the swap
            $step->run();
        }
        $this->assertSame('1.0.1', $this->installedVersion());
        $status = new UpgradeStatus($this->dir . '/var/work/status.json');
        $status->write(UpgradeStatus::RUNNING, 4, 6);
        $this->assertFalse($service->recoverIfDead(), 'a live upgrade is left alone');
        $raw = json_decode((string) file_get_contents($this->dir . '/var/work/status.json'), true);
        $raw['time'] = time() - UpgradeStatus::STALE_SECONDS - 5;
        file_put_contents($this->dir . '/var/work/status.json', json_encode($raw));
        $this->assertTrue($service->recoverIfDead());
        $this->assertSame('1.0.0', $this->installedVersion());
        $this->assertSame('rolled_back', $status->read()['state']);
    }

    public function testRunnerUndoesStartedStepsInReverseAndReportsNeedsManual(): void
    {
        $log = [];
        $make = function (string $name, bool $failRun, bool $failUndo) use (&$log): UpgradeStep {
            return new class ($name, $failRun, $failUndo, $log) implements UpgradeStep, ChangesShop {
                private $name;
                private $failRun;
                private $failUndo;
                private $log;

                public function __construct($name, $failRun, $failUndo, &$log)
                {
                    $this->name = $name;
                    $this->failRun = $failRun;
                    $this->failUndo = $failUndo;
                    $this->log = &$log;
                }

                public function label(): string
                {
                    return $this->name;
                }

                public function run(): void
                {
                    $this->log[] = 'run ' . $this->name;
                    if ($this->failRun) {
                        throw new \RuntimeException('x');
                    }
                }

                public function undo(): void
                {
                    $this->log[] = 'undo ' . $this->name;
                    if ($this->failUndo) {
                        throw new \RuntimeException('y');
                    }
                }
            };
        };
        $status = new UpgradeStatus($this->dir . '/st.json');
        $runner = new UpgradeRunner($status);
        $finished = 0;
        $result = $runner->run(
            [$make('a', false, false), $make('b', true, false), $make('c', false, false)],
            function () use (&$log): void {
                $log[] = 'rebuild';
            },
            function () use (&$finished): void {
                $finished++;
            }
        );
        $this->assertSame('rolled_back', $result);
        $this->assertSame(['run a', 'run b', 'undo b', 'undo a', 'rebuild'], $log);
        $this->assertSame(1, $finished);

        $finished = 0;
        $result = $runner->run(
            [$make('a', false, true), $make('b', true, false)],
            function (): void {
            },
            function () use (&$finished): void {
                $finished++;
            }
        );
        $this->assertSame('needs_manual', $result);
        $this->assertSame(0, $finished, 'the shop stays in maintenance mode when the restore failed');
    }

    /** N3189: files are back but the rebuild (setup:upgrade) failed -> the shop must not stay on 503. */
    public function testFailedRebuildAfterRestoredFilesLeavesMaintenanceMode(): void
    {
        $log = [];
        $step = new class ($log) implements UpgradeStep {
            private $log;

            public function __construct(array &$log)
            {
                $this->log = &$log;
            }

            public function label(): string
            {
                return 's';
            }

            public function run(): void
            {
                throw new \RuntimeException('setup:upgrade failed');
            }

            public function undo(): void
            {
                $this->log[] = 'undo';
            }
        };
        $changing = new class ($log) implements UpgradeStep, \GetDropFlow\FreeShippingBar\Model\Upgrade\ChangesShop {
            private $log;

            public function __construct(array &$log)
            {
                $this->log = &$log;
            }

            public function label(): string
            {
                return 'swap';
            }

            public function run(): void
            {
                $this->log[] = 'swap';
            }

            public function undo(): void
            {
                $this->log[] = 'restored files';
            }
        };
        $finished = 0;
        $runner = new UpgradeRunner(new UpgradeStatus($this->dir . '/st-n3189.json'));
        $result = $runner->run(
            [$changing, $step],
            function (): void {
                throw new \RuntimeException('ArgumentCountError in setup:upgrade');
            },
            function () use (&$finished): void {
                $finished++;
            }
        );
        $this->assertSame('needs_manual', $result);
        $this->assertContains('restored files', $log);
        $this->assertSame(1, $finished, 'maintenance mode is left once the previous files are back');
    }

    /** N3189: bin/magento is broken (same DI error), so "maintenance:disable" fails: the flag file is removed directly. */
    public function testMaintenanceFlagIsRemovedEvenWhenBinMagentoIsBroken(): void
    {
        $flag = $this->dir . '/var/.maintenance.flag';
        $marker = $this->dir . '/var/work/maintenance-by-upgrade';
        @mkdir(dirname($marker), 0777, true);
        file_put_contents($flag, '');
        file_put_contents($marker, '1');
        $broken = new class implements CommandRunner {
            public function magento(array $arguments): string
            {
                throw new \ArgumentCountError('ServiceFactory::__construct() 6 passed, exactly 7 expected');
            }
        };
        \GetDropFlow\FreeShippingBar\Model\Upgrade\Step\MaintenanceStep::leave($broken, $marker, $flag);
        $this->assertFileDoesNotExist($flag);
        $this->assertFileDoesNotExist($marker);
    }

    /** A maintenance mode the owner had switched on before the upgrade (no marker) is never touched. */
    public function testOwnersOwnMaintenanceFlagIsKept(): void
    {
        $flag = $this->dir . '/var/.maintenance.flag';
        @mkdir(dirname($flag), 0777, true);
        file_put_contents($flag, '');
        $runner = $this->fakeCommands();
        \GetDropFlow\FreeShippingBar\Model\Upgrade\Step\MaintenanceStep::leave(
            $runner,
            $this->dir . '/var/work/no-marker',
            $flag
        );
        $this->assertFileExists($flag);
    }

    private function facts(array $override = []): array
    {
        return $override + [
            'in_app_code' => true, 'module_writable' => true, 'parent_writable' => true,
            'can_run_commands' => true, 'php_found' => true, 'free_bytes' => Preflight::MIN_FREE_BYTES,
        ];
    }

    /**
     * The handoff that unit tests used to miss: the settings page queues, the background command runs. Both use
     * the same status file, and the second must not be refused because of what the first wrote.
     */
    public function testQueueThenWorkerHandoffRunsTheUpgrade(): void
    {
        $zip = $this->zipFor('1.0.1');
        $calls = 0;
        $commands = $this->fakeCommands();
        $service = $this->service($this->fakeHttp($zip, $this->signedManifest($zip, '1.0.1'), $calls), $commands);
        $manifest = $service->check(true)['manifest'];

        $this->assertSame([], $service->queue($manifest, $this->facts()), 'click: pre-flight passes');
        $this->assertSame('queued', $service->statusSummary()['state']);
        $this->assertSame(
            ['ALREADY_RUNNING'],
            $service->queue($manifest, $this->facts()),
            'a second click while queued is refused'
        );
        $this->assertSame([], $service->preflight($manifest, $this->facts(), true), 'the worker is not refused');

        // the worker: a fresh service object (new process) on the same files
        $worker = $this->service($this->fakeHttp($zip, $this->signedManifest($zip, '1.0.1'), $calls), $commands);
        $outcome = $worker->work($worker->peek()['manifest'], $this->facts());
        $this->assertSame([], $outcome['reasons']);
        $this->assertSame('done', $outcome['state']);
        $this->assertSame('1.0.1', $this->installedVersion());
    }

    public function testWorkerThatCannotStartTellsTheCardInsteadOfHanging(): void
    {
        $zip = $this->zipFor('1.0.1');
        $calls = 0;
        $service = $this->service(
            $this->fakeHttp($zip, $this->signedManifest($zip, '1.0.1'), $calls),
            $this->fakeCommands()
        );
        $manifest = $service->check(true)['manifest'];
        $service->queue($manifest, $this->facts());
        $outcome = $service->work($manifest, $this->facts(['php_found' => false]));
        $this->assertSame(['PHP_NOT_FOUND'], $outcome['reasons']);
        $state = $service->statusSummary();
        $this->assertSame('failed', $state['state']);
        $this->assertSame('PHP_NOT_FOUND', $state['reason']);
        $this->assertFalse($state['changed']);
    }

    public function testQueuedRequestNobodyPickedUpFailsAfterThirtySeconds(): void
    {
        $file = $this->dir . '/q.json';
        $status = new UpgradeStatus($file);
        $status->write(UpgradeStatus::QUEUED, 0, 6, 'Starting');
        $now = time();
        $this->assertSame('queued', $status->read($now + 10)['state']);
        $this->assertTrue($status->isBusy($now + 10));
        $late = $status->read($now + UpgradeStatus::START_TIMEOUT_SECONDS + 2);
        $this->assertSame('failed', $late['state']);
        $this->assertSame('START_TIMEOUT', $late['reason']);
        $this->assertFalse($late['changed']);
        $this->assertFalse($status->isBusy($now + 40), 'the person can click again');
    }

    public function testBadChecksumChangesNothingAndRebuildsNothing(): void
    {
        $zip = $this->zipFor('1.0.1');
        $calls = 0;
        $commands = $this->fakeCommands();
        $manifest = $this->signedManifest($zip, '1.0.1', null, str_repeat('0', 64));
        $service = $this->service($this->fakeHttp($zip, $manifest, $calls), $commands);
        $this->assertSame('failed', $service->execute($service->check(true)['manifest']));
        $state = $service->statusSummary();
        $this->assertSame('BAD_CHECKSUM', $state['reason']);
        $this->assertFalse($state['changed']);
        $this->assertSame([], $commands->log, 'no maintenance mode, no setup:upgrade, no compile');
        $this->assertSame('1.0.0', $this->installedVersion());
        $this->assertFileDoesNotExist($this->dir . '/var/work/package.zip');
    }

    public function testFailureBeforeTheSwapNeverRebuilds(): void
    {
        $zip = $this->zipFor('1.0.1');
        $calls = 0;
        $commands = $this->fakeCommands('maintenance:enable');
        $service = $this->service($this->fakeHttp($zip, $this->signedManifest($zip, '1.0.1'), $calls), $commands);
        $this->assertSame('failed', $service->execute($service->check(true)['manifest']));
        $this->assertNotContains('setup:upgrade --keep-generated', $commands->log);
        $this->assertNotContains('setup:di:compile', $commands->log);
        $this->assertSame('1.0.0', $this->installedVersion());
    }

    public function testRecoveryCleansLeftoversAndLeavesMaintenanceMode(): void
    {
        $zip = $this->zipFor('1.0.1');
        $calls = 0;
        $commands = $this->fakeCommands();
        $service = $this->service($this->fakeHttp($zip, $this->signedManifest($zip, '1.0.1'), $calls), $commands);
        $steps = $service->steps($service->check(true)['manifest']);
        foreach (array_slice($steps, 0, 4) as $step) {
            $step->run();
        }
        file_put_contents($this->dir . '/var/work/package.zip', 'x');
        mkdir($this->dir . '/var/work/new/leftover', 0775, true);
        $file = $this->dir . '/var/work/status.json';
        (new UpgradeStatus($file))->write(UpgradeStatus::RUNNING, 4, 6);
        $raw = json_decode((string) file_get_contents($file), true);
        $raw['time'] = time() - UpgradeStatus::STALE_SECONDS - 5;
        file_put_contents($file, json_encode($raw));

        $this->assertTrue($service->recoverIfDead());
        $this->assertSame('1.0.0', $this->installedVersion());
        $this->assertSame('maintenance:disable', end($commands->log));
        $this->assertFileDoesNotExist($this->dir . '/var/work/package.zip');
        $this->assertDirectoryDoesNotExist($this->dir . '/var/work/new');
        $this->assertDirectoryDoesNotExist($service->backupDir());
        $state = $service->statusSummary();
        $this->assertSame('rolled_back', $state['state']);
        $this->assertSame('INTERRUPTED', $state['reason']);
        $this->assertFalse($service->recoverIfDead(), 'nothing left to do the second time');
    }

    public function testRecoveryBeforeTheSwapReportsThatNothingWasChanged(): void
    {
        $zip = $this->zipFor('1.0.1');
        $calls = 0;
        $commands = $this->fakeCommands();
        $service = $this->service($this->fakeHttp($zip, $this->signedManifest($zip, '1.0.1'), $calls), $commands);
        $steps = $service->steps($service->check(true)['manifest']);
        foreach (array_slice($steps, 0, 3) as $step) { // killed right after "maintenance mode on"
            $step->run();
        }
        $file = $this->dir . '/var/work/status.json';
        (new UpgradeStatus($file))->write(UpgradeStatus::RUNNING, 3, 6);
        $raw = json_decode((string) file_get_contents($file), true);
        $raw['time'] = time() - UpgradeStatus::STALE_SECONDS - 5;
        file_put_contents($file, json_encode($raw));
        $this->assertTrue($service->recoverIfDead());
        $this->assertSame('failed', $service->statusSummary()['state']);
        $this->assertNotContains('setup:upgrade --keep-generated', $commands->log, 'nothing to rebuild');
        $this->assertSame('maintenance:disable', end($commands->log));
    }

    public function testDeadProcessIsDetectedWithoutWaitingAnHour(): void
    {
        if (!is_dir('/proc/self')) {
            $this->markTestSkipped('needs /proc');
        }
        $file = $this->dir . '/p.json';
        file_put_contents($file, json_encode([
            'state' => 'running', 'step' => 4, 'total' => 6, 'time' => time() - 120, 'pid' => 2147483000,
        ]));
        $status = new UpgradeStatus($file);
        $this->assertTrue($status->read()['stale'] ?? false, 'the process is gone and 2 minutes are over');
        file_put_contents($file, json_encode([
            'state' => 'running', 'step' => 4, 'total' => 6, 'time' => time() - 5, 'pid' => 2147483000,
        ]));
        $this->assertArrayNotHasKey('stale', $status->read(), 'too early to tell');
        file_put_contents($file, json_encode([
            'state' => 'running', 'step' => 4, 'total' => 6, 'time' => time() - 120, 'pid' => getmypid(),
        ]));
        $this->assertArrayNotHasKey('stale', $status->read(), 'the process is alive: a slow compile is not dead');
    }

    public function testRecoveryRetriesTheRebuildWhenAKilledChildStillRuns(): void
    {
        $zip = $this->zipFor('1.0.1');
        $calls = 0;
        $commands = $this->fakeCommands('setup:upgrade');
        $service = $this->service($this->fakeHttp($zip, $this->signedManifest($zip, '1.0.1'), $calls), $commands);
        $steps = $service->steps($service->check(true)['manifest']);
        foreach (array_slice($steps, 0, 4) as $step) {
            $step->run();
        }
        (new UpgradeStatus($this->dir . '/var/work/status.json'))->write(
            UpgradeStatus::RUNNING,
            5,
            6,
            '',
            '',
            []
        );
        $raw = json_decode((string) file_get_contents($this->dir . '/var/work/status.json'), true);
        $raw['pid'] = 99999999;
        $raw['time'] = time() - 120;
        file_put_contents($this->dir . '/var/work/status.json', json_encode($raw));
        $this->assertTrue($service->recoverIfDead());
        $state = (new UpgradeStatus($this->dir . '/var/work/status.json'))->read();
        $this->assertSame('rolled_back', $state['state'], 'the second try of the rebuild worked');
        $this->assertStringContainsString('Rebuild try 1 failed', (string) file_get_contents($this->dir . '/var/work/upgrade.log'));
    }

    public function testForcedRecoveryRetriesAfterNeedsManual(): void
    {
        $zip = $this->zipFor('1.0.1');
        $calls = 0;
        $commands = $this->fakeCommands();
        $service = $this->service($this->fakeHttp($zip, $this->signedManifest($zip, '1.0.1'), $calls), $commands);
        $steps = $service->steps($service->check(true)['manifest']);
        foreach (array_slice($steps, 0, 4) as $step) {
            $step->run();
        }
        (new UpgradeStatus($this->dir . '/var/work/status.json'))->write(UpgradeStatus::NEEDS_MANUAL, 6, 6);
        $this->assertFalse($service->recoverIfDead(), 'cron and the card leave needs_manual alone');
        $this->assertTrue($service->recoverIfDead(true), 'the command line --recover tries again');
        $this->assertSame('1.0.0', $this->installedVersion());
    }

    private function failingRebuild(string $command): object
    {
        return new class ($command) implements CommandRunner {
            public $log = [];
            private $command;

            public function __construct(string $command)
            {
                $this->command = $command;
            }

            public function magento(array $arguments): string
            {
                $this->log[] = implode(' ', $arguments);
                if ($arguments[0] === $this->command) {
                    throw new UpgradeRejected('COMMAND_FAILED', 'still broken');
                }
                return $arguments[0] === 'maintenance:status' ? 'Status: maintenance mode is not active.' : '';
            }
        };
    }

    public function testForcedRecoveryRebuildsWhenFilesWereAlreadyRestored(): void
    {
        // UPG-2: needs_manual after a failed rebuild; the old files are back and no backup is left
        $calls = 0;
        $commands = $this->fakeCommands();
        $service = $this->service($this->fakeHttp('', '', $calls), $commands);
        (new UpgradeStatus($this->dir . '/var/work/status.json'))->write(UpgradeStatus::NEEDS_MANUAL, 6, 6);
        $this->assertDirectoryDoesNotExist($service->backupDir());
        $this->assertTrue($service->recoverIfDead(true));
        $this->assertContains('setup:upgrade --keep-generated', $commands->log, 'the rebuild must run');
        $this->assertContains('cache:flush', $commands->log);
        $state = $service->statusSummary();
        $this->assertSame('recovered', $state['state'], 'UPG-5: a good --recover is not a "rolled back / interrupted" upgrade');
        $this->assertTrue($state['changed']);
        $this->assertArrayNotHasKey('reason', $state, 'no "interrupted" reason after a good recovery');
        $this->assertStringNotContainsString('interrupted', $state['message']);
        $this->assertStringContainsString('works again', $state['message']);
    }

    public function testForcedRecoveryStaysNeedsManualWhenTheRebuildStillFails(): void
    {
        $calls = 0;
        $commands = $this->failingRebuild('setup:upgrade');
        $service = $this->service($this->fakeHttp('', '', $calls), $commands);
        (new UpgradeStatus($this->dir . '/var/work/status.json'))->write(UpgradeStatus::NEEDS_MANUAL, 6, 6);
        $this->assertTrue($service->recoverIfDead(true));
        $state = $service->statusSummary();
        $this->assertSame('needs_manual', $state['state'], 'the fault is still there: must not say restored');
        $this->assertSame(3, count(array_keys($commands->log, 'setup:upgrade --keep-generated', true)), '3 tries');
    }

    public function testRecoverCommandIsTruthfulAboutAFailedRebuild(): void
    {
        if (!class_exists(\Symfony\Component\Console\Tester\CommandTester::class)) {
            $this->markTestSkipped('needs symfony/console (comes with Magento)');
        }
        $command = function (object $commands, string $state): array {
            $calls = 0;
            $service = $this->service($this->fakeHttp('', '', $calls), $commands);
            (new UpgradeStatus($this->dir . '/var/work/status.json'))->write($state, 6, 6);
            $factory = $this->createMock(\GetDropFlow\FreeShippingBar\Model\Upgrade\ServiceFactory::class);
            $factory->method('create')->willReturn($service);
            $tester = new \Symfony\Component\Console\Tester\CommandTester(
                new \GetDropFlow\FreeShippingBar\Console\Command\UpgradeCommand($factory)
            );
            $code = $tester->execute(['--recover' => true]);
            return [$code, $tester->getDisplay()];
        };
        [$code, $out] = $command($this->failingRebuild('setup:upgrade'), UpgradeStatus::NEEDS_MANUAL);
        $this->assertNotSame(0, $code);
        $this->assertStringNotContainsString('Restored.', $out);
        $this->assertStringContainsString('not in maintenance', $out);
        [$code, $out] = $command($this->fakeCommands(), UpgradeStatus::NEEDS_MANUAL);
        $this->assertSame(0, $code);
        $this->assertStringContainsString('Restored.', $out);
    }

    public function testNeedsManualCardTextIsTrueInEveryLocale(): void
    {
        // UPG-3: maintenance mode is off in this state; the text must say so and show the recover command
        $root = __DIR__ . '/../../../..';
        $php = (string) file_get_contents($root . '/Block/Adminhtml/System/Config/UpgradeCard.php');
        $this->assertSame(1, preg_match("/'needsManual' => \(string\) __\('((?:[^'\\\\]|\\\\.)*)'\)/", $php, $m));
        $en = str_replace("\\'", "'", $m[1]);
        $this->assertStringNotContainsString('stays in maintenance', $en);
        $this->assertStringContainsString('NOT in maintenance', $en);
        $this->assertStringContainsString('getdropflow:fsb:upgrade --recover', $en);
        foreach (['en_US', 'zh_Hans_CN', 'es_ES'] as $locale) {
            $found = '';
            foreach (file($root . '/i18n/' . $locale . '.csv') as $line) {
                $c = str_getcsv($line, ',', '"', '');
                if ($c[0] === $en) {
                    $found = $c[1] ?? '';
                }
            }
            $this->assertNotSame('', $found, $locale . ' has the needs_manual text');
            $this->assertStringContainsString('getdropflow:fsb:upgrade --recover', $found);
            $this->assertStringNotContainsString('您', $found);
            if ($locale === 'zh_Hans_CN') {
                $this->assertStringContainsString('没有处于维护模式', $found);
                $this->assertStringNotContainsString('保持维护模式', $found);
            }
            if ($locale === 'es_ES') {
                $this->assertStringContainsString('NO está en modo mantenimiento', $found);
                $this->assertStringNotContainsString('sigue en modo mantenimiento', $found);
            }
        }
    }

    private function moduleStaticFiles(): array
    {
        $files = [
            '/pub/static/adminhtml/Magento/backend/es_ES/GetDropFlow_FreeShippingBar/js/upgrade-card-v120.js',
            '/pub/static/frontend/Magento/luma/en_US/GetDropFlow_FreeShippingBar/css/bar.css',
            '/pub/static/frontend/Magento/luma/en_US/GetDropFlow_FreeShippingBar/js/view/bar-v120.js',
        ];
        foreach ($files as $file) {
            mkdir(dirname($this->dir . $file), 0775, true);
            file_put_contents($this->dir . $file, 'old-static');
        }
        return $files;
    }

    /** UPG-4: the rebuild wipes the module's static files and then fails: the shop must not be left without them. */
    public function testFailedRebuildLeavesTheModulesStaticFilesInPlace(): void
    {
        $mine = $this->moduleStaticFiles();
        $zip = $this->zipFor('1.0.1');
        $calls = 0;
        $commands = $this->failingRebuild('setup:static-content:deploy');
        $service = $this->service($this->fakeHttp($zip, $this->signedManifest($zip, '1.0.1'), $calls), $commands);
        $this->assertSame('needs_manual', $service->execute($service->check(true)['manifest']));
        foreach ($mine as $file) {
            $this->assertFileExists($this->dir . $file, 'UPG-4: ' . $file);
            $this->assertSame('old-static', file_get_contents($this->dir . $file));
        }
        $this->assertDirectoryDoesNotExist($this->dir . '/var/work/static-stash', 'the stash is not left behind');
        $this->assertSame('1.0.0', $this->installedVersion());
    }

    /** UPG-4: a failing --recover keeps the static files too, and a working one lets the deploy replace them. */
    public function testForcedRecoveryKeepsStaticFilesWhenTheRebuildFailsAndDropsTheStashWhenItWorks(): void
    {
        $mine = $this->moduleStaticFiles();
        $calls = 0;
        $service = $this->service($this->fakeHttp('', '', $calls), $this->failingRebuild('setup:static-content:deploy'));
        (new UpgradeStatus($this->dir . '/var/work/status.json'))->write(UpgradeStatus::NEEDS_MANUAL, 6, 6);
        $this->assertTrue($service->recoverIfDead(true));
        $this->assertSame('needs_manual', $service->statusSummary()['state']);
        foreach ($mine as $file) {
            $this->assertFileExists($this->dir . $file);
        }
        $service = $this->service($this->fakeHttp('', '', $calls), $this->fakeCommands());
        $this->assertTrue($service->recoverIfDead(true));
        $this->assertSame('recovered', $service->statusSummary()['state']);
        $this->assertDirectoryDoesNotExist($this->dir . '/var/work/static-stash');
    }

    public function testStaticStepSetsAsideAndPutsBack(): void
    {
        $mine = $this->moduleStaticFiles();
        $keep = $this->dir . '/pub/static/version1/keep.txt';
        mkdir(dirname($keep), 0775, true);
        file_put_contents($keep, 'x');
        $step = new \GetDropFlow\FreeShippingBar\Model\Upgrade\Step\ClearStaticStep($this->dir, $this->dir . '/stash');
        $step->run();
        foreach ($mine as $file) {
            $this->assertFileDoesNotExist($this->dir . $file);
        }
        mkdir(dirname($this->dir . $mine[0]), 0775, true); // a half deployed new file
        file_put_contents($this->dir . $mine[0], 'new');
        $step->undo();
        foreach ($mine as $file) {
            $this->assertSame('old-static', file_get_contents($this->dir . $file));
        }
        $this->assertFileExists($keep);
        $this->assertDirectoryDoesNotExist($this->dir . '/stash');
    }

    /** UPG-4: in needs_manual the card text is written by PHP, not by the (possibly missing) static script. */
    public function testNeedsManualCardIsRenderedServerSideInEveryLocale(): void
    {
        $root = __DIR__ . '/../../../..';
        $php = (string) file_get_contents($root . '/Block/Adminhtml/System/Config/UpgradeCard.php');
        $this->assertStringContainsString('UpgradeStatus::NEEDS_MANUAL', $php);
        $this->assertStringContainsString("\$texts['needsManual']", $php);
        $this->assertStringNotContainsString("CardFallback::html() . '</div>'", $php, 'no unconditional "script missing" notice');
        $this->assertSame(1, preg_match("/'recovered' => \(string\) __\('((?:[^'\\\\]|\\\\.)*)'\)/", $php, $m));
        $en = $m[1];
        $this->assertStringNotContainsString('interrupted', $en);
        $js = (string) file_get_contents($root . '/view/adminhtml/web/js/upgrade-card-v120.js');
        $this->assertStringContainsString("s.state === 'recovered'", $js);
        foreach (['en_US', 'zh_Hans_CN', 'es_ES'] as $locale) {
            $found = '';
            foreach (file($root . '/i18n/' . $locale . '.csv') as $line) {
                $c = str_getcsv($line, ',', '"', '');
                if ($c[0] === $en) {
                    $found = $c[1] ?? '';
                }
            }
            $this->assertNotSame('', $found, $locale . ' has the recovered text');
            $this->assertStringNotContainsString('您', $found);
            if ($locale === 'es_ES') {
                $this->assertStringContainsString('su versión', $found);
                $this->assertDoesNotMatchRegularExpression('/\b(tu|tus|ti)\b/i', $found);
            }
        }
    }

    public function testPhpLocatorTakesTheWebServersVersion(): void
    {
        $locator = new \GetDropFlow\FreeShippingBar\Model\Upgrade\PhpLocator();
        $exists = function (array $paths): callable {
            return function (string $p) use ($paths): bool {
                return in_array($p, $paths, true);
            };
        };
        $never = function (string $p): string {
            return '';
        };
        // the default "php" is 8.5, the website runs 8.3 and php8.3 exists: take it
        $this->assertSame('/usr/bin/php8.3', $locator->locate(
            ['/usr/bin'],
            '8',
            '3',
            $exists(['/usr/bin/php', '/usr/bin/php8.3']),
            function (string $p): string {
                return '8.5';
            }
        ));
        $this->assertSame('/usr/bin/php83', $locator->locate(['/usr/bin'], '8', '3', $exists(['/usr/bin/php83']), $never));
        // only a plain php: it is used only when it really is 8.3
        $this->assertSame('/usr/bin/php', $locator->locate(['/usr/bin'], '8', '3', $exists(['/usr/bin/php']), function (string $p): string {
            return "8.3\n";
        }));
        $this->assertSame('', $locator->locate(['/usr/bin'], '8', '3', $exists(['/usr/bin/php']), function (string $p): string {
            return '8.5';
        }), 'no matching php: no guess');
    }

    public function testPreflightKnowsWhenNoMatchingPhpExists(): void
    {
        $zip = $this->zipFor('1.0.1');
        $parser = new ReleaseManifestParser();
        $manifest = $parser->parse($this->signedManifest($zip, '1.0.1'), $this->public);
        $ok = [
            'key_present' => true, 'in_app_code' => true, 'module_writable' => true, 'parent_writable' => true,
            'has_zip' => true, 'can_run_commands' => true, 'free_bytes' => Preflight::MIN_FREE_BYTES,
            'upgrade_running' => false, 'current_version' => '1.0.0',
        ];
        $this->assertSame(['PHP_NOT_FOUND'], (new Preflight($parser))->check(['php_found' => false] + $ok, $manifest));
    }

    public function testPreflightGivesPlainReasons(): void
    {
        $zip = $this->zipFor('1.0.1');
        $parser = new ReleaseManifestParser();
        $manifest = $parser->parse($this->signedManifest($zip, '1.0.1', '1.0.0'), $this->public);
        $pre = new Preflight($parser);
        $ok = [
            'key_present' => true, 'in_app_code' => true, 'module_writable' => true, 'parent_writable' => true,
            'has_zip' => true, 'can_run_commands' => true, 'free_bytes' => Preflight::MIN_FREE_BYTES,
            'upgrade_running' => false, 'current_version' => '1.0.0',
        ];
        $this->assertSame([], $pre->check($ok, $manifest));
        $this->assertSame(['NOT_IN_APP_CODE'], $pre->check(['in_app_code' => false] + $ok, $manifest));
        $this->assertSame(['NOT_WRITABLE'], $pre->check(['module_writable' => false] + $ok, $manifest));
        $this->assertSame(['LOW_DISK'], $pre->check(['free_bytes' => 5] + $ok, $manifest));
        $this->assertSame(['ALREADY_RUNNING'], $pre->check(['upgrade_running' => true] + $ok, $manifest));
        $this->assertSame(['NOT_NEWER'], $pre->check(['current_version' => '1.0.1'] + $ok, $manifest));
        $this->assertContains('TOO_OLD', $pre->check(['current_version' => '0.9.0'] + $ok, $manifest));
        $this->assertSame(['CANNOT_RUN_COMMANDS'], $pre->check(['can_run_commands' => false] + $ok, $manifest));
        $this->assertSame(['NO_PUBLIC_KEY'], $pre->check(['key_present' => false] + $ok, $manifest));
    }

    public function testStatusFileStaleAndDamaged(): void
    {
        $file = $this->dir . '/status.json';
        $status = new UpgradeStatus($file);
        $this->assertSame('idle', $status->read()['state']);
        file_put_contents($file, '{broken');
        $this->assertSame('idle', $status->read()['state']);
        $status->write(UpgradeStatus::RUNNING, 1, 6, 'x');
        $this->assertTrue($status->isRunning());
        $this->assertFalse($status->isRunning(time() + UpgradeStatus::STALE_SECONDS + 5));
    }

    /** web/1002 N995-1: "newest version" is the larger of the cached release and the installed version. */
    public function testNewestVersionIsNeverBelowTheInstalledOne(): void
    {
        $calls = 0;
        $service = $this->service($this->fakeHttp('x', '{}', $calls), $this->fakeCommands(), '1.2.0');
        $this->assertSame('1.2.0', $service->newestKnown('1.1.0'), 'old cache, newer module installed by hand');
        $this->assertSame('1.2.0', $service->newestKnown('1.2.0'));
        $this->assertSame('1.3.0', $service->newestKnown('1.3.0'), 'a newer release still shows');
        $this->assertSame('1.2.0', $service->newestKnown(''), 'nothing cached');
        $this->assertSame('1.10.0', $service->newestKnown('1.10.0'), 'numeric, not text, comparison');
        $this->assertSame('1.2.0', $service->newestKnown('garbage'), 'unreadable cache value never shows');
        $this->assertSame('1.2.0', $service->newestKnown('1.1.0'));
    }

    /** web/1002 N995-1: the card sentence stays the same in all three languages; only the number changes. */
    public function testNewestVersionLabelUnchangedInThreeLanguages(): void
    {
        $root = __DIR__ . '/../../../..';
        $php = (string) file_get_contents($root . '/Block/Adminhtml/System/Config/UpgradeCard.php');
        $this->assertStringContainsString("'latest' => (string) __('Newest version:')", $php);
        $expected = ['en_US' => 'Newest version:', 'es_ES' => 'Última versión:', 'zh_Hans_CN' => '最新版本：'];
        foreach ($expected as $locale => $text) {
            $found = '';
            foreach (file($root . '/i18n/' . $locale . '.csv', FILE_IGNORE_NEW_LINES) as $line) {
                $c = str_getcsv($line, ',', '"', '');
                if (($c[0] ?? '') === 'Newest version:') {
                    $found = $c[1] ?? '';
                }
            }
            $this->assertSame($text, $found, $locale);
        }
        $js = (string) file_get_contents($root . '/view/adminhtml/web/js/upgrade-card-v120.js');
        $this->assertStringContainsString("t.latest + ' ' + data.latest", $js);
    }

    /** web/1002 N992-1: every settings card starts with a visible-after-6s sentence, translated, never blank. */
    public function testCardsHaveAFallbackSentenceInThreeLanguages(): void
    {
        $root = __DIR__ . '/../../../..';
        foreach (['UpgradeCard', 'AuthorizeCard', 'UsageCard'] as $card) {
            $php = (string) file_get_contents($root . '/Block/Adminhtml/System/Config/' . $card . '.php');
            $this->assertStringContainsString('CardFallback::html()', $php, $card);
        }
        $fallback = (string) file_get_contents($root . '/Block/Adminhtml/System/Config/CardFallback.php');
        preg_match("/__\\('(.+)'\\);/", $fallback, $m);
        $this->assertNotEmpty($m[1] ?? '');
        foreach (['es_ES', 'zh_Hans_CN'] as $locale) {
            $have = [];
            foreach (file($root . '/i18n/' . $locale . '.csv', FILE_IGNORE_NEW_LINES) as $line) {
                $c = str_getcsv($line, ',', '"', '');
                $have[$c[0]] = $c[1] ?? '';
            }
            $this->assertArrayHasKey($m[1], $have, $locale);
            $this->assertNotSame($m[1], $have[$m[1]], $locale);
        }
        foreach (['upgrade-card-v120', 'authorize-card-v120', 'usage-card'] as $js) {
            $this->assertStringContainsString('$root.empty()', (string) file_get_contents(
                $root . '/view/adminhtml/web/js/' . $js . '.js'
            ), $js . ' must clear the fallback when it runs');
        }
    }
}
