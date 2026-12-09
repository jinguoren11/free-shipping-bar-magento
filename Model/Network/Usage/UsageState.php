<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

// COPY of dropshipkit src/Usage/UsageState.php (namespace line and one use line differ only). Change the original, then copy again.

namespace GetDropFlow\FreeShippingBar\Model\Network\Usage;

/** Where the reporter remembers its own state (a small JSON text in the store settings; a fake in tests). read() never throws; write() may fail silently. */
interface UsageState
{
    /** @return array<string,mixed> */
    public function read(): array;

    /** @param array<string,mixed> $state */
    public function write(array $state): void;
}
