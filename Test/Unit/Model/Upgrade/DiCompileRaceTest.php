<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model\Upgrade;

use GetDropFlow\FreeShippingBar\Model\Upgrade\CommandRunner;
use GetDropFlow\FreeShippingBar\Model\Upgrade\GeneratedCleaner;
use GetDropFlow\FreeShippingBar\Model\Upgrade\RetryingCommandRunner;
use GetDropFlow\FreeShippingBar\Model\Upgrade\ShellCommandRunner;
use GetDropFlow\FreeShippingBar\Model\Upgrade\UpgradeRejected;
use PHPUnit\Framework\TestCase;

/**
 * The di:compile "Directory not empty" race: clean generated/ first, retry that failure, log the output tail.
 */
class DiCompileRaceTest extends TestCase
{
    private $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/fsb-race-' . bin2hex(random_bytes(4));
        foreach (['generated/code/Magento/A', 'generated/metadata', 'generated/keep'] as $d) {
            mkdir($this->root . '/' . $d, 0777, true);
        }
        file_put_contents($this->root . '/generated/code/Magento/A/x.php', 'x');
        file_put_contents($this->root . '/generated/metadata/m.php', 'm');
        file_put_contents($this->root . '/generated/keep/k.php', 'k');
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->root));
    }

    public function testCleanerRemovesCodeAndMetadataOnly(): void
    {
        $this->assertTrue((new GeneratedCleaner($this->root, 3, 0))->clean());
        $this->assertDirectoryDoesNotExist($this->root . '/generated/code');
        $this->assertDirectoryDoesNotExist($this->root . '/generated/metadata');
        $this->assertFileExists($this->root . '/generated/keep/k.php');
    }

    public function testCleanerIsFineWhenFoldersAreMissing(): void
    {
        $cleaner = new GeneratedCleaner($this->root . '/nowhere', 2, 0);
        $this->assertTrue($cleaner->clean());
    }

    public function testCleanerReportsFailureAfterAllTries(): void
    {
        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            $this->markTestSkipped('root ignores folder permissions');
        }
        chmod($this->root . '/generated/code/Magento/A', 0555);
        $this->assertFalse((new GeneratedCleaner($this->root, 2, 0))->clean());
        chmod($this->root . '/generated/code/Magento/A', 0755);
    }

    public function testCompileCleansFirstAndRetriesOnDirectoryNotEmpty(): void
    {
        $inner = $this->inner(2);
        $logged = [];
        $runner = new RetryingCommandRunner($inner, new GeneratedCleaner($this->root, 1, 0), function ($l) use (&$logged) {
            $logged[] = $l;
        }, 0);
        $runner->magento(['setup:di:compile']);
        $this->assertSame(3, $inner->calls);
        $this->assertSame([true, true, true], $inner->cleanBefore);
        $this->assertCount(2, $logged);
    }

    public function testStopsAfterTwoRetriesAndRethrows(): void
    {
        $inner = $this->inner(99);
        $runner = new RetryingCommandRunner($inner, new GeneratedCleaner($this->root, 1, 0), null, 0);
        $this->expectException(UpgradeRejected::class);
        try {
            $runner->magento(['setup:di:compile']);
        } finally {
            $this->assertSame(3, $inner->calls);
        }
    }

    /** web/1013: any other di:compile failure is retried once (after cleaning generated/), then rethrown. */
    public function testOtherFailureIsRetriedOnceAfterCleaning(): void
    {
        $inner = $this->inner(1, 'Allowed memory size exhausted');
        $logged = [];
        $runner = new RetryingCommandRunner($inner, new GeneratedCleaner($this->root, 1, 0), function ($l) use (&$logged) {
            $logged[] = $l;
        }, 0);
        $runner->magento(['setup:di:compile']);
        $this->assertSame(2, $inner->calls);
        $this->assertSame([true, true], $inner->cleanBefore, 'generated/ is emptied again before the retry');
        $this->assertCount(1, $logged);
    }

    public function testOtherFailureStopsAfterOneRetry(): void
    {
        $inner = $this->inner(99, 'Allowed memory size exhausted');
        $runner = new RetryingCommandRunner($inner, new GeneratedCleaner($this->root, 1, 0), null, 0);
        try {
            $runner->magento(['setup:di:compile']);
            $this->fail('should throw');
        } catch (UpgradeRejected $e) {
            $this->assertSame(2, $inner->calls);
        }
    }

    /** web/1013: the exit code and up to 4 KB of the output tail reach upgrade.log. */
    public function testLogCarriesExitCodeAndFourKilobyteTail(): void
    {
        $logged = [];
        mkdir($this->root . '/bin');
        file_put_contents(
            $this->root . '/bin/magento',
            '<?php fwrite(STDERR, "HEAD-OLD\n"); for ($i = 0; $i < 400; $i++) { fwrite(STDERR, "#$i stack frame of the failing compile\n"); } fwrite(STDERR, "REAL-REASON-AT-END\n"); exit(7);'
        );
        $runner = new ShellCommandRunner(PHP_BINARY, $this->root, function ($l) use (&$logged) {
            $logged[] = $l;
        });
        try {
            $runner->magento(['setup:di:compile']);
            $this->fail('should throw');
        } catch (UpgradeRejected $e) {
            $this->assertStringContainsString('setup:di:compile exit 7:', $logged[0]);
        }
        $this->assertStringContainsString('REAL-REASON-AT-END', $logged[0]);
        $this->assertStringNotContainsString('HEAD-OLD', $logged[0]);
        $this->assertGreaterThan(3000, strlen($logged[0]));
        $this->assertLessThanOrEqual(4200, strlen($logged[0]));
    }

    public function testOtherCommandsPassThroughUntouched(): void
    {
        $inner = $this->inner(0);
        (new RetryingCommandRunner($inner, new GeneratedCleaner($this->root, 1, 0), null, 0))->magento(['cache:flush']);
        $this->assertSame(1, $inner->calls);
        $this->assertDirectoryExists($this->root . '/generated/code');
    }

    public function testProcessRunnerLogsOutputTailWithoutSecrets(): void
    {
        $logged = [];
        mkdir($this->root . '/bin');
        file_put_contents(
            $this->root . '/bin/magento',
            '<?php fwrite(STDERR, str_repeat("e", 900) . "\nlicense_key=ABC123SECRET\nrmdir(x): Directory not empty\n"); exit(2);'
        );
        $runner = new ShellCommandRunner(PHP_BINARY, $this->root, function ($l) use (&$logged) {
            $logged[] = $l;
        });
        try {
            $runner->magento(['setup:di:compile']);
            $this->fail('should throw');
        } catch (UpgradeRejected $e) {
            $this->assertStringContainsString('Directory not empty', $e->getMessage());
        }
        // web/1001: the one-line summary first, then the last lines of the output one per log line
        $this->assertGreaterThan(1, count($logged));
        $this->assertStringContainsString('Directory not empty', $logged[0]);
        $this->assertLessThanOrEqual(4200, strlen($logged[0]));
        $this->assertStringNotContainsString('ABC123SECRET', implode("\n", $logged));
        $this->assertStringContainsString('Directory not empty', implode("\n", $logged));
    }

    /** web/1001 N992-3: the last 40 lines of a failing command go to upgrade.log, without secrets or e-mails. */
    public function testFailingCommandLogsLast40LinesRedacted(): void
    {
        $logged = [];
        mkdir($this->root . '/bin');
        file_put_contents(
            $this->root . '/bin/magento',
            '<?php for ($i = 1; $i <= 100; $i++) { fwrite(STDERR, "line $i\n"); }'
            . 'fwrite(STDERR, "mail owner@example.com password=hunter2 token: abcDEF123\n");'
            . 'fwrite(STDERR, "db mysql://root:s3cret@localhost/x Authorization: Bearer abc.def.ghi\n");'
            . 'fwrite(STDERR, "hash ' . str_repeat('a1', 30) . ' done\n"); exit(2);'
        );
        $runner = new ShellCommandRunner(PHP_BINARY, $this->root, function ($l) use (&$logged) {
            $logged[] = $l;
        });
        try {
            $runner->magento(['setup:di:compile']);
            $this->fail('should throw');
        } catch (UpgradeRejected $e) {
            $this->assertSame('COMMAND_FAILED', $e->reason);
            $this->assertStringNotContainsString('owner@example.com', $e->getMessage());
        }
        $all = implode("\n", $logged);
        $lines = array_values(array_filter($logged, static function (string $l): bool {
            return strpos($l, '  | ') === 0;
        }));
        $this->assertCount(40, $lines, 'exactly the last 40 lines');
        $this->assertStringContainsString('line 100', implode("\n", $lines));
        $this->assertStringNotContainsString('line 62', implode("\n", $lines), 'older than the last 40 lines');
        foreach (['owner@example.com', 'hunter2', 'abcDEF123', 's3cret', 'abc.def.ghi', str_repeat('a1', 30)] as $secret) {
            $this->assertStringNotContainsString($secret, $all, 'secret leaked into upgrade.log: ' . $secret);
        }
        $this->assertStringContainsString('***', $all);
    }

    /** web/1001 N992-3: a "Directory not empty" line followed by a long trace must still be retried. */
    public function testRaceMessageSurvivesALongTrace(): void
    {
        mkdir($this->root . '/bin');
        file_put_contents(
            $this->root . '/bin/magento',
            '<?php fwrite(STDERR, "rmdir(/x): Directory not empty\n" . str_repeat("#1 trace line of the stack\n", 60)); exit(2);'
        );
        try {
            (new ShellCommandRunner(PHP_BINARY, $this->root))->magento(['setup:di:compile']);
            $this->fail('should throw');
        } catch (UpgradeRejected $e) {
            $this->assertTrue(RetryingCommandRunner::isCleanupRace($e->getMessage()));
        }
    }

    public function testLastLinesKeepsShortOutputAndSkipsEmptyLines(): void
    {
        $this->assertSame(['a', 'b'], ShellCommandRunner::lastLines("a\n\n  \r\nb\n"));
        $this->assertSame([], ShellCommandRunner::lastLines(''));
        $this->assertCount(40, ShellCommandRunner::lastLines(implode("\n", range(1, 500))));
        $long = ShellCommandRunner::lastLines(str_repeat('x y ', 400));
        $this->assertLessThanOrEqual(404, strlen($long[0]));
    }

    public function testUpgradeCardTellsWhereTheLogIsInEveryLanguage(): void
    {
        $card = (string) file_get_contents(__DIR__ . '/../../../../Block/Adminhtml/System/Config/UpgradeCard.php');
        $this->assertSame(1, preg_match("/'logHint' => \(string\) __\('([^']+)'\)/", $card, $m));
        $this->assertStringContainsString('var/getdropflow_fsb_upgrade/upgrade.log', $m[1]);
        foreach (['es_ES', 'zh_Hans_CN'] as $locale) {
            $csv = (string) file_get_contents(__DIR__ . '/../../../../i18n/' . $locale . '.csv');
            $this->assertStringContainsString('"' . $m[1] . '","', $csv, $locale . ' lacks the log hint');
            $this->assertStringNotContainsString('"' . $m[1] . '","' . $m[1] . '"', $csv, $locale . ' not translated');
        }
        $js = (string) file_get_contents(__DIR__ . '/../../../../view/adminhtml/web/js/upgrade-card-v120.js');
        $this->assertStringContainsString('t.logHint', $js);
    }

    public function testProcessRunnerReturnsOutputOnSuccess(): void
    {
        mkdir($this->root . '/bin');
        file_put_contents($this->root . '/bin/magento', '<?php echo "ok ", $argv[1];');
        $this->assertSame('ok cache:flush', (new ShellCommandRunner(PHP_BINARY, $this->root))->magento(['cache:flush']));
    }

    public function testGroupTitlesAreSpecificInEveryLanguage(): void
    {
        $xml = (string) file_get_contents(__DIR__ . '/../../../../etc/adminhtml/system.xml');
        foreach (['Authorization', 'Updates', 'General'] as $generic) {
            $this->assertStringNotContainsString('<label>' . $generic . '</label>', $xml);
        }
        foreach (['en_US', 'es_ES', 'zh_Hans_CN'] as $locale) {
            $csv = (string) file_get_contents(__DIR__ . '/../../../../i18n/' . $locale . '.csv');
            foreach (['Store authorization', 'Plugin updates', 'Bar settings'] as $title) {
                $this->assertStringContainsString('"' . $title . '",', $csv, $locale . ' ' . $title);
            }
        }
    }

    private function inner(int $failTimes, string $message = 'rmdir(generated/code/Magento): Directory not empty'): object
    {
        $root = $this->root;
        return new class ($failTimes, $message, $root) implements CommandRunner {
            public $calls = 0;
            public $fail;
            public $cleanBefore = [];
            private $message;
            private $root;

            public function __construct(int $fail, string $message, string $root)
            {
                $this->fail = $fail;
                $this->message = $message;
                $this->root = $root;
            }

            public function magento(array $arguments): string
            {
                $this->calls++;
                $this->cleanBefore[] = !is_dir($this->root . '/generated/code');
                // simulate a web request writing a class right after the clean-up
                if ($this->calls <= $this->fail) {
                    @mkdir($this->root . '/generated/code/Magento', 0777, true);
                    throw new UpgradeRejected('COMMAND_FAILED', $this->message);
                }
                return '';
            }
        };
    }
}
