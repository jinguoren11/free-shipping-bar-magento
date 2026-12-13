<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Upgrade;

/**
 * Runs "php bin/magento ..." with proc_open (download edition only), so the real stdout/stderr of a failing command
 * is available. Every argument is escaped; a non-zero exit becomes an UpgradeRejected that carries the end of the
 * output, and that same tail (last 500 characters) goes to upgrade.log through $log.
 */
class ShellCommandRunner implements CommandRunner
{
    private const TAIL = 500;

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
            throw new UpgradeRejected(
                'COMMAND_FAILED',
                'A Magento command failed: ' . $name . ' ' . substr($tail, -300)
            );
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
        $text = (string) preg_replace(
            '/((?:key|secret|token|password|passwd|authorization|license)[\w-]*\s*[=:]\s*)\S+/i',
            '$1***',
            trim($output)
        );
        $text = (string) preg_replace('/\s*[\r\n]+\s*/', ' | ', $text);
        return strlen($text) > self::TAIL ? substr($text, -self::TAIL) : $text;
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
