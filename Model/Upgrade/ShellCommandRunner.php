<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Upgrade;

/**
 * Runs "php bin/magento ..." with proc_open (download edition only), so the real stdout/stderr of a failing command
 * is available. Every argument is escaped; a non-zero exit becomes an UpgradeRejected that carries the end of the
 * output, and that same tail (last 4096 characters, web/1013) goes to upgrade.log through $log, followed by the last 40 lines
 * (redacted) one per log line.
 */
class ShellCommandRunner implements CommandRunner
{
    private const TAIL = 4096;
    public const LAST_LINES = 40;
    private const LINE_MAX = 400;

    /** @var string */
    private $phpBinary;
    /** @var string */
    private $root;
    /** @var callable|null function (string $line): void */
    private $log;

    /**
     * @param string $phpBinary php program that matches the PHP of the web server
     * @param string $root Magento root folder
     * @param callable|null $log receives one line of text for upgrade.log
     */
    public function __construct(string $phpBinary, string $root, ?callable $log = null)
    {
        $this->phpBinary = $phpBinary;
        $this->root = $root;
        $this->log = $log;
    }

    /**
     * @inheritDoc
     */
    public function magento(array $arguments): string
    {
        $name = (string) ($arguments[0] ?? '');
        $command = implode(' ', array_map('escapeshellarg', array_merge(
            [$this->phpBinary, '-d', 'memory_limit=-1', $this->root . '/bin/magento'],
            array_values($arguments)
        )));
        $pipes = [];
        $process = @proc_open(
            $command,
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $this->root
        );
        if (!is_resource($process)) {
            throw new UpgradeRejected('COMMAND_FAILED', 'A Magento command failed: ' . $name . ' could not be started');
        }
        $output = $this->readBoth($pipes);
        $code = proc_close($process);
        if ($code !== 0) {
            $tail = self::tail($output);
            $this->note($name . ' exit ' . $code . ': ' . $tail);
            // web/1001 (N992-3): the last 40 lines, one per log line, so the real reason can be read afterwards
            $this->note($name . ' last ' . self::LAST_LINES . ' lines of output (secrets and e-mail addresses hidden):');
            foreach (self::lastLines($output) as $line) {
                $this->note('  | ' . $line);
            }
            $message = 'A Magento command failed: ' . $name . ' ' . substr($tail, -300);
            // web/1001: the "Directory not empty" line can be followed by a long stack trace and fall outside the
            // last 300 characters; the retry decision must still see it.
            if (stripos($output, 'Directory not empty') !== false && stripos($message, 'Directory not empty') === false) {
                $message .= ' (Directory not empty)';
            }
            throw new UpgradeRejected('COMMAND_FAILED', $message);
        }
        return $output;
    }

    /**
     * Last 500 characters of a command output, single line, with anything that looks like a key or password hidden.
     *
     * @param string $output
     * @return string
     */
    public static function tail(string $output): string
    {
        $text = implode(' | ', array_map(
            static function (string $line): string {
                return trim(self::redact($line));
            },
            preg_split('/\r\n|\r|\n/', trim($output)) ?: []
        ));
        $text = (string) preg_replace('/(?: \| )+/', ' | ', $text);
        return strlen($text) > self::TAIL ? substr($text, -self::TAIL) : $text;
    }

    /**
     * The last 40 non-empty lines of a command output, each cut to 400 characters, with keys, tokens, passwords,
     * long secret-looking strings and e-mail addresses hidden.
     *
     * @param string $output
     * @return string[]
     */
    public static function lastLines(string $output): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $output) ?: [];
        $lines = array_values(array_filter(array_map('rtrim', $lines), static function (string $l): bool {
            return trim($l) !== '';
        }));
        $lines = array_slice($lines, -self::LAST_LINES);
        return array_map([self::class, 'redact'], $lines);
    }

    /**
     * Hides anything in one line that could be a secret or a personal address.
     *
     * @param string $line
     * @return string
     */
    public static function redact(string $line): string
    {
        $line = (string) preg_replace('/\bBearer\s+\S+/i', 'Bearer ***', $line);
        $line = (string) preg_replace(
            '/((?:key|secret|token|password|passwd|pwd|authorization|license|bearer|credential)[\w-]*["\']?\s*[=:]\s*["\']?)[^\s"\']+/i',
            '$1***',
            $line
        );
        $line = (string) preg_replace('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', '***@***', $line);
        $line = (string) preg_replace('#://[^/\s:@]+:[^/\s@]+@#', '://***:***@', $line);
        $line = (string) preg_replace('/\b[A-Za-z0-9+=]{40,}\b/', '***', $line);
        return strlen($line) > self::LINE_MAX ? substr($line, 0, self::LINE_MAX) . '...' : $line;
    }

    /**
     * @param resource[] $pipes
     * @return string stdout and stderr together
     */
    private function readBoth(array $pipes): string
    {
        $output = '';
        foreach ($pipes as $pipe) {
            stream_set_blocking($pipe, false);
        }
        while ($pipes) {
            $read = array_values($pipes);
            $write = null;
            $except = null;
            if (@stream_select($read, $write, $except, 1) === false) {
                break;
            }
            foreach ($read as $pipe) {
                $chunk = fread($pipe, 65536);
                if ($chunk !== false && $chunk !== '') {
                    $output .= $chunk;
                }
                if (feof($pipe)) {
                    fclose($pipe);
                    unset($pipes[array_search($pipe, $pipes, true)]);
                }
            }
        }
        return $output;
    }

    /**
     * @param string $line
     * @return void
     */
    private function note(string $line): void
    {
        if ($this->log !== null) {
            ($this->log)($line);
        }
    }
}
