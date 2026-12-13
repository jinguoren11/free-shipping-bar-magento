<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Usage;

use GetDropFlow\FreeShippingBar\Model\Authorization\Domain;
use GetDropFlow\FreeShippingBar\Model\Authorization\ServerKey;
use GetDropFlow\FreeShippingBar\Model\Authorization\Store;
use GetDropFlow\FreeShippingBar\Model\Upgrade\ServiceFactory;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ProductMetadataInterface;

/**
 * What the free shipping bar says about itself in its daily check-in (download edition only): the three versions, the
 * store's country and language. This plugin has no usage numbers, so nothing else is sent.
 */
class FsbUsageContext implements UsageContext
{
    /** @var Store */
    private $store;
    /** @var Domain */
    private $domain;
    /** @var ServiceFactory */
    private $factory;
    /** @var ProductMetadataInterface */
    private $metadata;
    /** @var ScopeConfigInterface */
    private $config;

    /**
     * @param Store $store
     * @param Domain $domain
     * @param ServiceFactory $factory
     * @param ProductMetadataInterface $metadata
     * @param ScopeConfigInterface $config
     */
    public function __construct(
        Store $store,
        Domain $domain,
        ServiceFactory $factory,
        ProductMetadataInterface $metadata,
        ScopeConfigInterface $config
    ) {
        $this->store = $store;
        $this->domain = $domain;
        $this->factory = $factory;
        $this->metadata = $metadata;
        $this->config = $config;
    }

    /**
     * The switch "Send usage statistics" (web/939), default on. Only an explicit 0 turns it off; an unreadable setting counts as on.
     *
     * @inheritDoc
     */
    public function enabled(): bool
    {
        try {
            $value = $this->config->getValue('getdropflow_fsb/usage/enabled');
            return !($value === '0' || $value === 0 || $value === false);
        } catch (\Throwable $e) {
            return true;
        }
    }

    /**
     * @inheritDoc
     */
    public function product(): string
    {
        return ServerKey::PRODUCT;
    }

    /**
     * @inheritDoc
     */
    public function credential(): ?string
    {
        $credential = $this->store->credential();
        return $credential === '' ? null : $credential;
    }

    /**
     * @inheritDoc
     */
    public function domain(): string
    {
        return $this->domain->get();
    }

    /**
     * @inheritDoc
     */
    public function baseUrl(): string
    {
        return ServerKey::BASE_URL;
    }

    /**
     * @inheritDoc
     */
    public function pluginVersion(): string
    {
        try {
            return $this->factory->create()->currentVersion();
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * @inheritDoc
     */
    public function magentoVersion(): string
    {
        try {
            return (string) $this->metadata->getVersion();
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * @inheritDoc
     */
    public function phpVersion(): string
    {
        return PHP_VERSION;
    }

    /**
     * @inheritDoc
     */
    public function country(): string
    {
        return $this->value('general/country/default');
    }

    /**
     * @inheritDoc
     */
    public function locale(): string
    {
        return $this->value('general/locale/code');
    }

    /**
     * @inheritDoc
     */
    public function usage(): array
    {
        return [];
    }

    /**
     * One setting as text, '' when missing.
     *
     * @param string $path
     * @return string
     */
    private function value(string $path): string
    {
        try {
            return trim((string) $this->config->getValue($path));
        } catch (\Throwable $e) {
            return '';
        }
    }
}
