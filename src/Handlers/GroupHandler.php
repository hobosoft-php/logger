<?php

namespace Hobosoft\Library\Logger\Handlers;

use Hobosoft\Library\Logger\Contracts\HandlerOptions\ClosableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\FlushableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\ResettableInterface;
use Hobosoft\Library\Logger\Contracts\Handlers\HandlerInterface;
use Hobosoft\Library\Logger\LogItem;

/**
 * Passes a clone of every item to each handler in a group.
 */
class GroupHandler extends AbstractHandler implements FlushableInterface, ClosableInterface, ResettableInterface
{
    /**
     * @param array<HandlerInterface> $handlers
     */
    public function __construct(
        protected array $handlers = [],
    ) {
    }

    /**
     * Returns true if at least one handler in the group handled the item.
     */
    public function handle(LogItem $item): bool
    {
        $ret = false;
        foreach ($this->handlers as $handler) {
            if ($handler->handle(clone $item) === true) {
                $ret = true;
            }
        }
        return $ret;
    }

    public function close(): void
    {
        foreach ($this->handlers as $handler) {
            if ($handler instanceof ClosableInterface) {
                $handler->close();
            }
        }
    }

    public function reset(): void
    {
        foreach ($this->handlers as $handler) {
            if ($handler instanceof ResettableInterface) {
                $handler->reset();
            }
        }
    }

    public function flush(): void
    {
        foreach ($this->handlers as $handler) {
            if ($handler instanceof FlushableInterface) {
                $handler->flush();
            }
        }
    }
}
