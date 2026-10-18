<?php

namespace Hobosoft\Logger\Contracts\Handlers;

use Hobosoft\Logger\LogItem;

interface ProcessorInterface
{
    /**
     * Process a log record.
     */
    public function process(LogItem $item): LogItem;

    /**
     * Process a batch of log records.
     *
     * @param array<LogItem> $items
     * @return array<LogItem>
     */
    public function processBatch(array $items): array;
}
