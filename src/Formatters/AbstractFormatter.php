<?php

namespace Hobosoft\Library\Logger\Formatters;

use Hobosoft\Library\Logger\Contracts\Handlers\FormatterInterface;
use Hobosoft\Library\Logger\LogItem;

abstract class AbstractFormatter implements FormatterInterface
{
    abstract public function format(LogItem $item): LogItem;

    public function formatBatch(array $items): array
    {
        return array_map($this->format(...), $items);
    }
}
