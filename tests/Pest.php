<?php

use Hobosoft\Library\Logger\Contracts\HandlerOptions\ClosableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\FlushableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\ResettableInterface;
use Hobosoft\Library\Logger\Contracts\LogLevel;
use Hobosoft\Library\Logger\Handlers\AbstractHandler;
use Hobosoft\Library\Logger\LogItem;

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
 * Handler that records every item and lifecycle call it receives, for asserting on cascade output.
 */
class CollectingWriter extends AbstractHandler implements FlushableInterface, ClosableInterface, ResettableInterface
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
