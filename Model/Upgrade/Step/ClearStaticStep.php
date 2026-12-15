<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Upgrade\Step;

use GetDropFlow\FreeShippingBar\Model\Upgrade\ChangesShop;
use GetDropFlow\FreeShippingBar\Model\Upgrade\UpgradeStep;

/**
 * Deletes the OLD deployed static files of this module (pub/static/.../GetDropFlow_FreeShippingBar and the
 * matching var/view_preprocessed copy) before setup:static-content:deploy runs. The package files all carry a fixed
 * time stamp, so "static-content:deploy -f" adds new files but leaves an already deployed older file untouched
 * (web/992, N983-1). Only folders named exactly like this module are removed, nothing else under pub/static.
 */
class ClearStaticStep implements UpgradeStep, ChangesShop
{
    public const MODULE = 'GetDropFlow_FreeShippingBar';
    private const MAX_DEPTH = 5;

    /** @var string */
    private $root;

    /**
     * @param string $root Magento root folder (the one that holds pub/ and var/)
     */
    public function __construct(string $root)
    {
        $this->root = rtrim($root, '/');
    }

    /**
     * @inheritDoc
     */
    public function label(): string
    {
        return 'Clear old static files';
    }

    /**
     * @inheritDoc
     */
    public function run(): void
    {
        $this->clear();
    }

    /**
     * Nothing to restore: the rebuild after a rollback deploys the files again.
     *
     * @inheritDoc
     */
    public function undo(): void
    {
        return;
    }

    /**
     * Removes the module's static folders; returns how many were removed.
     *
     * @return int
     */
    public function clear(): int
    {
        $count = 0;
        foreach (['/pub/static', '/var/view_preprocessed/pub/static'] as $base) {
            foreach ($this->find($this->root . $base, 0) as $dir) {
                Files::removeTree($dir);
                $count++;
            }
        }
        return $count;
    }

    /**
     * @param string $dir
     * @param int $depth
     * @return string[]
     */
    private function find(string $dir, int $depth): array
    {
        if ($depth > self::MAX_DEPTH || !is_dir($dir) || is_link($dir)) {
            return [];
        }
        $found = [];
        foreach (scandir($dir) ?: [] as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }
            $path = $dir . '/' . $name;
            if ($name === self::MODULE && $depth > 0) {
                $found[] = $path;
            } elseif (!is_link($path) && is_dir($path) && $name !== '_cache') {
                $found = array_merge($found, $this->find($path, $depth + 1));
            }
        }
        return $found;
    }
}
