<?php

namespace Hobosoft\Logger\Writers;

use Hobosoft\Logger\Contracts\HandlerOptions\ClosableInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\FlushableInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\ResettableInterface;
use Hobosoft\Logger\Contracts\Handlers\HandlerInterface;
use Hobosoft\Logger\LogItem;

/**
 * Passes every item to each of a group of handlers.
 */
class GroupWriter extends AbstractWriter
{
    /**
     * @param array<HandlerInterface> $writers
     */
    public function __construct(
        protected array $writers = [],
    ) {
    }

    /**
     * Returns true if at least one handler in the group handled the item.
     */
    public function handle(LogItem $item): bool
    {
        $ret = false;
        foreach ($this->writers as $writer) {
            if ($writer->handle(clone $item) === true) {
                $ret = true;
            }
        }
        return $ret;
    }

    public function close(): void
    {
        foreach ($this->writers as $writer) {
            if ($writer instanceof ClosableInterface) {
                $writer->close();
            }
        }
    }

    public function reset(): void
    {
        foreach ($this->writers as $writer) {
            if ($writer instanceof ResettableInterface) {
                $writer->reset();
            }
        }
    }

    public function flush(): void
    {
        foreach ($this->writers as $writer) {
            if ($writer instanceof FlushableInterface) {
                $writer->flush();
            }
        }
    }
}
