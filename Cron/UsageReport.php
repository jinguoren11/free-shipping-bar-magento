<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Cron;

use GetDropFlow\FreeShippingBar\Model\Network\UsageService;

/**
 * Download edition only. Every 15 minutes: asks whether the daily usage check-in is due (at most one a day, one after the
 * store was authorized, one after an upgrade). Silent on every failure; never runs on a page request.
 */
class UsageReport
{
    /**
     * @var UsageService
     */
    private $usage;

    /**
     * @param UsageService $usage
     */
    public function __construct(UsageService $usage)
    {
        $this->usage = $usage;
    }

    /**
     * Runs the check.
     *
     * @return void
     */
    public function execute(): void
    {
        $this->usage->reportIfDue();
    }
}
