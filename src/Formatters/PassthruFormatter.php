<?php

namespace Hobosoft\Logger\Formatters;

use Hobosoft\Logger\LogItem;

class PassthruFormatter extends AbstractFormatter
{
    public function format(LogItem $item): LogItem
    {
        return $item;
    }
}
