<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Network;

use GetDropFlow\FreeShippingBar\Model\Authorization\Domain;
use GetDropFlow\FreeShippingBar\Model\Authorization\ServerKey;
use GetDropFlow\FreeShippingBar\Model\Authorization\Store;
use GetDropFlow\FreeShippingBar\Model\Network\Usage\UsageContext;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ProductMetadataInterface;

/**
 * What the free shipping bar says about itself in the daily usage check-in: versions, country, language. No numbers
 * (the bar counts nothing), no customers, no orders. Every method is cheap and never throws.
 */
class FsbUsageContext implements UsageContext
{
    /** @var Store */
    private $store;
    /** @var Domain */
    private $domain;
    /** @var ProductMetadataInterface */
    private $metadata;
    /** @var ScopeConfigInterface */
    private $scopeConfig;

    /**
     * @param Store $store
     * @param Domain $domain
     * @param ProductMetadataInterface $metadata
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(Store $store, Domain $domain, ProductMetadataInterface $metadata, ScopeConfigInterface $scopeConfig)
    {
        $this->store = $store;
        $this->domain = $domain;
        $this->metadata = $metadata;
        $this->scopeConfig = $scopeConfig;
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
        try {
            $c = $this->store->credential();
            return $c === '' ? null : $c;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @inheritDoc
     */
    public function domain(): string
    {
        try {
            return $this->domain->get();
        } catch (\Throwable $e) {
            return '';
        }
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
            $json = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/composer.json'), true);
            return is_array($json) && is_string($json['version'] ?? null) ? $json['version'] : '';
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
        return $this->config('general/country/default');
    }

    /**
     * @inheritDoc
     */
    public function locale(): string
    {
        return $this->config('general/locale/code');
    }

    /**
     * @inheritDoc
     */
    public function usage(): array
    {
        return [];
    }

    /**
     * One configuration value, '' when missing.
     *
     * @param string $path
     * @return string
     */
    private function config(string $path): string
    {
        try {
            return trim((string) $this->scopeConfig->getValue($path));
        } catch (\Throwable $e) {
            return '';
        }
    }
}
