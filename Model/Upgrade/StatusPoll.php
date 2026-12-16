<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Upgrade;

/**
 * web/1013: what the status poll of the settings page answers while an upgrade is in progress.
 *
 * During the upgrade the module files are already the new version while Magento's compiled DI metadata is still the
 * old one, so building the UpgradeService (ServiceFactory::create(), which loads many classes) in that window can fail
 * with an ArgumentCountError (seen on 1.1.0 -> 1.2.0). In that window the poll only reads the small status file and
 * returns a static answer; nothing is instantiated through DI.
 */
class StatusPoll
{
    /**
     * The static answer, or null when the poll must do the normal work (nothing running, a finished result, or a
     * dead upgrade that has to be recovered).
     *
     * @param array $status result of UpgradeStatus::read()
     * @return array|null same shape as the normal answer of the Status endpoint
     */
    public static function inProgress(array $status): ?array
    {
        $state = (string) ($status['state'] ?? '');
        if (!in_array($state, [UpgradeStatus::QUEUED, UpgradeStatus::RUNNING], true) || !empty($status['stale'])) {
            return null;
        }
        return [
            'current' => '',
            'latest' => '',
            'newer' => true,
            'notes' => [],
            'error' => '',
            'checked_at' => 0,
            'blocked_by' => [],
            'status' => $status,
        ];
    }
}
