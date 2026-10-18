<?php

namespace Hobosoft\Logger\Writers;

use Hobosoft\Logger\LogItem;

/**
 * Prints each formatted item to the output buffer.
 */
class PrintWriter extends AbstractWriter
{
    public function handle(LogItem $item): bool
    {
        print((string) $this->formatRecord($item));
        return true;
    }
}
