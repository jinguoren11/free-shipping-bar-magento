<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Upgrade;

/**
 * Wraps the real runner. Before setup:di:compile it empties generated/code and generated/metadata itself, and when
 * the compile still fails with "Directory not empty" (a web request wrote a class while Magento was deleting) it
 * cleans and tries again, up to two more times; any other failure is tried once more after a clean (web/1013: a
 * one-off first failure was seen on a clean 1.1.0 -> 1.2.0 upgrade), before the failure reaches the upgrade and
 * triggers the roll-back.
 */
class RetryingCommandRunner implements CommandRunner
{
    private const EXTRA_TRIES = 2;
    /** Retries for a failure that is not the "Directory not empty" race. */
    private const OTHER_TRIES = 1;

    /** @var CommandRunner */
    private $inner;
    /** @var GeneratedCleaner */
    private $cleaner;
    /** @var callable|null */
    private $log;
    /** @var int */
    private $delay;

    /**
     * @param CommandRunner $inner
     * @param GeneratedCleaner $cleaner
     * @param callable|null $log receives one line of text for upgrade.log
     * @param int $delay seconds to wait before a retry (tests use 0)
     */
    public function __construct(CommandRunner $inner, GeneratedCleaner $cleaner, ?callable $log = null, int $delay = 1)
    {
        $this->inner = $inner;
        $this->cleaner = $cleaner;
        $this->log = $log;
        $this->delay = $delay;
    }

    /**
     * @inheritDoc
     */
    public function magento(array $arguments): string
    {
        if (($arguments[0] ?? '') !== 'setup:di:compile') {
            return $this->inner->magento($arguments);
        }
        $this->clean();
        for ($try = 0;; $try++) {
            try {
                return $this->inner->magento($arguments);
            } catch (UpgradeRejected $e) {
                $race = self::isCleanupRace($e->getMessage());
                $max = $race ? self::EXTRA_TRIES : self::OTHER_TRIES;
                if ($try >= $max) {
                    throw $e;
                }
                $this->note($race
                    ? 'setup:di:compile hit "Directory not empty", retry ' . ($try + 1) . ' of ' . self::EXTRA_TRIES
                    : 'setup:di:compile failed, cleaned generated/code and generated/metadata, retry '
                        . ($try + 1) . ' of ' . self::OTHER_TRIES);
                if ($this->delay > 0) {
                    sleep($this->delay);
                }
                $this->clean();
            }
        }
    }

    /**
     * True for the failure caused by files appearing in generated/ while it is being deleted.
     *
     * @param string $message
     * @return bool
     */
    public static function isCleanupRace(string $message): bool
    {
        return stripos($message, 'Directory not empty') !== false;
    }

    /**
     * @return void
     */
    private function clean(): void
    {
        if (!$this->cleaner->clean()) {
            $this->note('generated/code or generated/metadata could not be fully emptied before di:compile');
        }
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
