<?php

namespace Hobosoft\Logger\Formatters;

use Hobosoft\Logger\LogItem;

class NewlineInsertingFormatter extends AbstractFormatter
{
    public function format(LogItem $item): LogItem
    {
        $item->formatted = $item . "\n";
        return $item;
    }
}
