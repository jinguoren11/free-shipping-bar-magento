<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Usage;

use GetDropFlow\FreeShippingBar\Model\Authorization\Transport;

/**
 * Download edition only. The daily usage check-in of the free shipping bar and the notice when the store is disconnected.
 * Never throws; never runs on a page request (only the cron job and the Disconnect button call it).
 */
class UsageService
{
    /** @var FsbUsageContext */
    private $context;
    /** @var FlagUsageState */
    private $state;
    /** @var Transport */
    private $transport;
    /** @var UsageReporter|null */
    private $reporter;

    /**
     * @param FsbUsageContext $context
     * @param FlagUsageState $state
     * @param Transport $transport
     */
    public function __construct(FsbUsageContext $context, FlagUsageState $state, Transport $transport)
    {
        $this->context = $context;
        $this->state = $state;
        $this->transport = $transport;
    }

    /**
     * Sends the report when one is due (cron).
     *
     * @return string one of the UsageReporter result words
     */
    public function reportIfDue(): string
    {
        try {
            return $this->reporter()->reportIfDue();
        } catch (\Throwable $e) {
            return UsageReporter::FAILED;
        }
    }

    /**
     * "Check now": reports at once (a failure changes nothing). Only when the store is authorized.
     *
     * @return string
     */
    public function reportNow(): string
    {
        try {
            return $this->reporter()->reportIfDue(true);
        } catch (\Throwable $e) {
            return UsageReporter::FAILED;
        }
    }

    /**
     * Disconnect: call BEFORE the credential is removed. Best effort; the reporting state is cleared.
     *
     * @param string $reason fixed words only
     * @return void
     */
    public function noticeLeaving(string $reason): void
    {
        try {
            $this->reporter()->sendUninstall($reason);
            $this->reporter()->forget();
        } catch (\Throwable $e) {
            return;
        }
    }

    /**
     * The switch was turned from off to on: the next cron run counts as the first report again (web/939).
     *
     * @return void
     */
    public function forget(): void
    {
        try {
            $this->reporter()->forget();
        } catch (\Throwable $e) {
            return;
        }
    }

    /**
     * The text of "View what will be sent"; '' when the store is not authorized.
     *
     * @return string
     */
    public function preview(): string
    {
        try {
            return $this->reporter()->preview();
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * The reporter, built on first use.
     *
     * @return UsageReporter
     */
    private function reporter(): UsageReporter
    {
        if ($this->reporter === null) {
            $transport = $this->transport;
            $this->reporter = new UsageReporter(
                $this->context,
                $this->state,
                static function (string $method, string $url, array $headers, string $body) use ($transport): int {
                    return (int) $transport->send($method, $url, $headers, $body)['status'];
                },
                static function (): int {
                    return time();
                },
                static function (string $line): void {
                    return; // a check-in is not worth a log entry
                }
            );
        }
        return $this->reporter;
    }
}
