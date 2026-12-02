<?php

namespace Hobosoft\Library\Logger\Processors;

use Hobosoft\Library\Logger\Contracts\Handlers\ProcessorInterface;
use Hobosoft\Library\Logger\LogItem;

abstract class AbstractProcessor implements ProcessorInterface
{
    abstract public function process(LogItem $item): LogItem;

    public function processBatch(array $items): array
    {
        return array_map($this->process(...), $items);
    }
}
