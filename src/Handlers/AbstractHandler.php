<?php

namespace Hobosoft\Library\Logger\Handlers;

use Hobosoft\Library\Logger\Contracts\Handlers\HandlerInterface;
use Hobosoft\Library\Logger\LogItem;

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
