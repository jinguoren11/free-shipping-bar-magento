<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Network;

use GetDropFlow\FreeShippingBar\Model\Network\Usage\UsageState;
use Magento\Framework\FlagManager;

/**
 * The reporter's small state (when the last report went out, what it held) in Magento's flag table. Nothing secret in it.
 */
class FlagUsageState implements UsageState
{
    private const FLAG = 'getdropflow_fsb_usage';

    /** @var FlagManager */
    private $flags;

    /**
     * @param FlagManager $flags
     */
    public function __construct(FlagManager $flags)
    {
        $this->flags = $flags;
    }

    /**
     * @inheritDoc
     */
    public function read(): array
    {
        try {
            $data = $this->flags->getFlagData(self::FLAG);
            return is_array($data) ? $data : [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * @inheritDoc
     */
    public function write(array $state): void
    {
        $this->flags->saveFlag(self::FLAG, $state);
    }
}
