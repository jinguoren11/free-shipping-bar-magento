<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

// COPY of dropshipkit src/Usage/UsageContext.php (namespace line and one use line differ only). Change the original, then copy again.

namespace GetDropFlow\FreeShippingBar\Model\Network\Usage;

/**
 * Task web/061: what one plugin knows about itself when it reports its usage. One implementation per module (GetDropFlow core, Personalizer, Social).
 * Every method must be cheap and must never throw for a missing value: return '' / null / [] instead.
 */
interface UsageContext
{
    /** 'getdropflow' | 'personalizer' | 'social' */
    public function product(): string;

    /** the site token of this store (preferred) or, when there is none, the license key; null = this store is not authorized (nothing is sent). Never log it. */
    public function credential(): ?string;

    /** host name of the store, no scheme or path */
    public function domain(): string;

    /** base address of the license server; only https is used */
    public function baseUrl(): string;

    public function pluginVersion(): string;

    public function magentoVersion(): string;

    public function phpVersion(): string;

    /** 2 letters or '' */
    public function country(): string;

    /** like en_US or '' */
    public function locale(): string;

    /** @return array<string,int> any numbers this module has; UsagePayload keeps only the whitelisted keys */
    public function usage(): array;
}
