<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Controller\Adminhtml\Upgrade;

use GetDropFlow\FreeShippingBar\Model\Upgrade\StatusPoll;
use GetDropFlow\FreeShippingBar\Model\Upgrade\UpgradeStatus;
use Magento\Framework\Controller\ResultInterface;

/**
 * Progress of a running upgrade, read from the status file (no network). Also restores an upgrade that died.
 *
 * web/1013: while an upgrade is in progress the answer comes from the status file alone (StatusPoll); the service
 * is not built, because DI metadata and module files do not match during that window. Do not add constructor
 * arguments to this class or to ServiceFactory without keeping that in mind (ServiceFactoryContractTest).
 */
class Status extends AbstractUpgrade
{
    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        $running = StatusPoll::inProgress((new UpgradeStatus($this->factory->statusFile()))->read());
        if ($running !== null) {
            return $this->json->create()->setData($running);
        }
        $service = $this->factory->create();
        $service->recoverIfDead();

        return $this->json->create()->setData($this->describe($service, $service->peek()));
    }
}
