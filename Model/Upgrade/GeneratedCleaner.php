<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Upgrade;

/**
 * Empties generated/code and generated/metadata with PHP before setup:di:compile runs. di:compile clears them first
 * and fails ("rmdir: Directory not empty") when a web request writes a generated class at that very moment; doing it
 * here lets us retry that step quietly.
 */
class GeneratedCleaner
{
    private const FOLDERS = ['generated/code', 'generated/metadata'];

    /** @var string */
    private $root;
    /** @var int */
    private $tries;
    /** @var int seconds between tries */
    private $delay;

    /**
     * @param string $root Magento root folder
     * @param int $tries how many times to try before giving up
     * @param int $delay seconds to wait between tries
     */
    public function __construct(string $root, int $tries = 3, int $delay = 1)
    {
        $this->root = rtrim($root, '/');
        $this->tries = max(1, $tries);
        $this->delay = max(0, $delay);
    }

    /**
     * Deletes both folders. Returns true when they are gone, false when something is still left after all tries.
     *
     * @return bool
     */
    public function clean(): bool
    {
        for ($try = 1; $try <= $this->tries; $try++) {
            $left = false;
            foreach (self::FOLDERS as $folder) {
                $left = !$this->removeTree($this->root . '/' . $folder) || $left;
            }
            if (!$left) {
                return true;
            }
            if ($try < $this->tries && $this->delay > 0) {
                sleep($this->delay);
            }
        }
        return false;
    }

    /**
     * Recursive delete that never throws and never follows links. A file created while we delete makes the final
     * rmdir fail: that is reported as "not removed" so the caller can try again.
     *
     * @param string $dir
     * @return bool true when $dir no longer exists
     */
    private function removeTree(string $dir): bool
    {
        if (is_link($dir) || is_file($dir)) {
            return @unlink($dir) || !file_exists($dir);
        }
        if (!is_dir($dir)) {
            return true;
        }
        $ok = true;
        foreach (@scandir($dir) ?: [] as $name) {
            if ($name !== '.' && $name !== '..') {
                $ok = $this->removeTree($dir . '/' . $name) && $ok;
            }
        }
        return (@rmdir($dir) || !is_dir($dir)) && $ok;
    }
}
