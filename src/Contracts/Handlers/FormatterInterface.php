<?php

namespace Hobosoft\Logger\Contracts\Handlers;

use Hobosoft\Logger\LogItem;

interface FormatterInterface
{
    /**
     * Formats a log record, storing the result in LogItem::$formatted.
     */
    public function format(LogItem $item): LogItem;

    /**
     * Formats a batch of log records.
     *
     * @param array<LogItem> $items
     * @return array<LogItem>
     */
    public function formatBatch(array $items): array;
}
