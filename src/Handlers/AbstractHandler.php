<?php

namespace Hobosoft\Logger\Handlers;

use Hobosoft\Logger\Contracts\Handlers\HandlerInterface;
use Hobosoft\Logger\LogItem;

abstract class AbstractHandler implements HandlerInterface
{
    abstract public function handle(LogItem $item): bool;

    public function handleBatch(array $items): void
    {
        foreach ($items as $item) {
            $this->handle($item);
        }
    }
}
