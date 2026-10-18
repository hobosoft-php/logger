<?php

namespace Hobosoft\Logger\Formatters;

use Hobosoft\Logger\Contracts\Handlers\FormatterInterface;
use Hobosoft\Logger\LogItem;

abstract class AbstractFormatter implements FormatterInterface
{
    abstract public function format(LogItem $item): LogItem;

    public function formatBatch(array $items): array
    {
        return array_map($this->format(...), $items);
    }
}
