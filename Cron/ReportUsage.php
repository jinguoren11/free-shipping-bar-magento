<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Cron;

use GetDropFlow\FreeShippingBar\Model\Usage\UsageService;

/**
 * Download edition only. Hourly: the reporter itself decides whether a daily check-in is due (first one soon after
 * authorization, then once a day and once after an upgrade). Does nothing for a store that is not authorized.
 */
class ReportUsage
{
    /** @var UsageService */
    private $usage;

    /**
     * @param UsageService $usage
     */
    public function __construct(UsageService $usage)
    {
        $this->usage = $usage;
    }

    /**
     * Runs the check-in.
     *
     * @return void
     */
    public function execute(): void
    {
        $this->usage->reportIfDue();
    }
}
