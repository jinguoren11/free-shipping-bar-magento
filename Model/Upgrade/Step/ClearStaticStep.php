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
    /** @var string */
    private $stash;

    /**
     * @param string $root Magento root folder (the one that holds pub/ and var/)
     * @param string $stash folder outside pub/ where the removed folders are kept until the new ones are deployed
     *     (UPG-4). Empty: the folders are deleted for good (old behaviour).
     */
    public function __construct(string $root, string $stash = '')
    {
        $this->root = rtrim($root, '/');
        $this->stash = rtrim($stash, '/');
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
     * UPG-4: puts the old static folders back, so that a failed rebuild never leaves the shop without the
     * module's own CSS / JS (bar and settings card).
     *
     * @inheritDoc
     */
    public function undo(): void
    {
        $this->restore();
    }

    /**
     * Removes the module's static folders (keeping a copy in the stash when one is configured); returns how many
     * were removed.
     *
     * @return int
     */
    public function clear(): int
    {
        $count = 0;
        $index = $this->readIndex();
        foreach (['/pub/static', '/var/view_preprocessed/pub/static'] as $base) {
            foreach ($this->find($this->root . $base, 0) as $dir) {
                if ($this->stash !== '' && !isset($index[$dir])) {
                    $slot = 'd' . count($index);
                    Files::ensureDir($this->stash);
                    // a folder that cannot be kept is not removed: the deploy then only adds files (old behaviour
                    // of "-f" on an existing file) - better than a shop without its own static files
                    if (!Files::move($dir, $this->stash . '/' . $slot)) {
                        if (!Files::copyTree($dir, $this->stash . '/' . $slot)) {
                            Files::removeTree($this->stash . '/' . $slot);
                            continue;
                        }
                        Files::removeTree($dir);
                    }
                    $index[$dir] = $slot;
                    $this->writeIndex($index);
                } else {
                    Files::removeTree($dir);
                }
                $count++;
            }
        }
        return $count;
    }

    /**
     * Puts the kept folders back where they were (a half deployed folder of the same name is replaced) and empties
     * the stash. Returns how many folders were put back.
     *
     * @return int
     */
    public function restore(): int
    {
        $count = 0;
        foreach ($this->readIndex() as $dir => $slot) {
            $from = $this->stash . '/' . $slot;
            if (!is_dir($from)) {
                continue;
            }
            Files::removeTree($dir);
            Files::ensureDir(dirname($dir));
            if (Files::move($from, $dir) || (Files::copyTree($from, $dir))) {
                $count++;
            }
        }
        $this->discard();
        return $count;
    }

    /**
     * Throws the kept folders away (the new ones were deployed).
     *
     * @return void
     */
    public function discard(): void
    {
        if ($this->stash !== '') {
            Files::removeTree($this->stash);
        }
    }

    /**
     * @return array [original folder => slot in the stash]
     */
    private function readIndex(): array
    {
        if ($this->stash === '') {
            return [];
        }
        $data = json_decode(Files::read($this->stash . '/index.json'), true);
        return is_array($data) ? $data : [];
    }

    /**
     * @param array $index
     * @return void
     */
    private function writeIndex(array $index): void
    {
        Files::write($this->stash . '/index.json', (string) json_encode($index, JSON_UNESCAPED_SLASHES));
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
