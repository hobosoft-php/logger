<?php

use Hobosoft\Logger\Contracts\LogLevel;
use Hobosoft\Logger\LogItem;
use Hobosoft\Logger\Writers\NullWriter;

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
*/

function logItem(string $message = 'message', LogLevel $level = LogLevel::Info, array $context = []): LogItem
{
    return LogItem::create($level, $message, $context);
}

/**
 * Writer that records every item and lifecycle call it receives, for asserting on cascade output.
 */
class CollectingWriter extends NullWriter
{
    public array $items = [];
    public array $batches = [];
    public int $flushed = 0;
    public int $closed = 0;
    public int $resets = 0;

    public function handle(LogItem $item): bool
    {
        $this->items[] = $item;
        return true;
    }

    public function handleBatch(array $items): void
    {
        $this->batches[] = $items;
        parent::handleBatch($items);
    }

    public function flush(): void
    {
        $this->flushed++;
    }

    public function close(): void
    {
        $this->closed++;
    }

    public function reset(): void
    {
        $this->resets++;
    }

    public function messages(): array
    {
        return array_map(fn(LogItem $item) => $item->message, $this->items);
    }
}
