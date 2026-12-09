<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 * GENERATED COPY of magento/app/code/DropshipKit/Personalizer/Model/Usage/UsageState.php (dropshipkit) by build/sync-shared-components.php. Do not edit here: change the original and run the script.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Usage;

/** Where the reporter remembers its own state (a small JSON text in the store settings; a fake in tests). read() never throws; write() may fail silently. */
interface UsageState
{
    /** @return array<string,mixed> */
    public function read(): array;

    /** @param array<string,mixed> $state */
    public function write(array $state): void;
}
