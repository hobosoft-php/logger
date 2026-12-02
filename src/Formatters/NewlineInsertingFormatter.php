<?php

namespace Hobosoft\Library\Logger\Formatters;

use Hobosoft\Library\Logger\LogItem;

class NewlineInsertingFormatter extends AbstractFormatter
{
    public function format(LogItem $item): LogItem
    {
        $item->formatted = $item . "\n";
        return $item;
    }
}
