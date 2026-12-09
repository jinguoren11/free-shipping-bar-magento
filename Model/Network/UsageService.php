<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Network;

use GetDropFlow\FreeShippingBar\Model\Authorization\Transport;
use GetDropFlow\FreeShippingBar\Model\Network\Usage\UsageReporter;

/**
 * The daily usage check-in of the bar (cron only, never a page request) and the notice when the store is disconnected.
 * Never throws; every failure is silent.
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
     * Sends the report when one is due.
     *
     * @return string one of the UsageReporter words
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
     * "Disconnect this store": call BEFORE the credential is removed. Best effort; the reporting state is cleared.
     *
     * @param string $reason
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
     * The text of "View what will be sent" ('' = nothing is sent because the store is not authorized).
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
     * The reporter, made once.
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
                    return $transport->send($method, $url, $headers, $body)['status'];
                },
                static function (): int {
                    return time();
                },
                static function (string $line): void {
                    return; // a check-in is not worth a log entry: silent
                }
            );
        }
        return $this->reporter;
    }
}
