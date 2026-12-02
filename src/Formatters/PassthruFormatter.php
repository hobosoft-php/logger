<?php

namespace Hobosoft\Library\Logger\Formatters;

use Hobosoft\Library\Logger\LogItem;

class PassthruFormatter extends AbstractFormatter
{
    public function format(LogItem $item): LogItem
    {
        return $item;
    }
}
