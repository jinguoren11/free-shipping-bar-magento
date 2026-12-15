<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Config\Backend;

use GetDropFlow\FreeShippingBar\Model\BarColorRule;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;

/**
 * Refuses to save a progress bar color that is not "#rgb" / "#rrggbb" (N968-1). Empty is allowed: the bar then
 * uses the default blue.
 */
class BarColor extends Value
{
    /**
     * @inheritDoc
     * @throws LocalizedException
     */
    public function beforeSave()
    {
        $value = trim((string) $this->getValue());
        if ($value !== '' && !BarColorRule::isValid($value)) {
            throw new LocalizedException(
                __('Progress Bar Color must be a hex color such as #3b6ea5 or #fb0: a # followed by 3 or 6 characters from 0-9 and a-f. Nothing was saved.')
            );
        }
        $this->setValue($value);
        return parent::beforeSave();
    }
}
