<?php

namespace Hobosoft\Logger\Writers;

use Hobosoft\Logger\LogItem;

/**
 * Discards every item.
 */
class NullWriter extends AbstractWriter
{
    public function handle(LogItem $item): bool
    {
        return true;
    }
}
