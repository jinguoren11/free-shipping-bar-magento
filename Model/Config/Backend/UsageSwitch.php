<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Config\Backend;

use GetDropFlow\FreeShippingBar\Model\Usage\UsageService;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Registry;

/**
 * Saves "Send usage statistics" (web/939). When the switch goes from off to on, the reporting state is cleared, so the next cron run is a first report again.
 * It touches nothing else: not the authorization, not the upgrade.
 */
class UsageSwitch extends Value
{
    /** @var UsageService */
    private $usage;

    /**
     * @param Context $context
     * @param Registry $registry
     * @param ScopeConfigInterface $config
     * @param TypeListInterface $cacheTypeList
     * @param UsageService $usage
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        UsageService $usage,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
        $this->usage = $usage;
    }

    /**
     * @inheritDoc
     */
    public function afterSave()
    {
        if ($this->isValueChanged() && (string) $this->getValue() === '1') {
            $this->usage->forget(); // never throws
        }
        return parent::afterSave();
    }
}
