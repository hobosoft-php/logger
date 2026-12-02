<?php

namespace Hobosoft\Library\Logger\Handlers;

use Hobosoft\Library\Logger\Contracts\HandlerOptions\CascadableOutputSingleInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\ClosableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\FlushableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\FormattableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\ResettableInterface;
use Hobosoft\Library\Logger\Contracts\Traits\CascadeOutputSingleTrait;
use Hobosoft\Library\Logger\Contracts\Traits\FormattableHandlerTrait;
use Hobosoft\Library\Logger\LogItem;

/**
 * Collects formatted items and passes them on to its output destination as a batch whenever
 * flushed, or once $maxLines items have been collected.  Without an output destination it keeps
 * the most recent $maxLines items, which can be read back with getItems().
 */
class BufferHandler extends AbstractHandler implements CascadableOutputSingleInterface, FlushableInterface, ClosableInterface, ResettableInterface, FormattableInterface
{
    use FormattableHandlerTrait;
    use CascadeOutputSingleTrait;

    /** @var array<LogItem> */
    protected array $items = [];

    public function __construct(
        string $name,
        protected int $maxLines = 1000,
    ) {
        $this->name = $name;
    }

    public function handle(LogItem $item): bool
    {
        $this->items[] = $this->formatRecord($item);
        if (count($this->items) >= $this->maxLines) {
            $this->flush();
            if (count($this->items) > $this->maxLines) {
                array_shift($this->items);
            }
        }
        return true;
    }

    /**
     * @return array<LogItem>
     */
    public function getItems(): array
    {
        return $this->items;
    }

    public function flush(): void
    {
        if ($this->items !== [] && $this->hasOutputDestination()) {
            $this->getOutputDestination()->handleBatch($this->items);
            $this->clear();
        }
        $this->forwardFlush();
    }

    public function close(): void
    {
        $this->flush();
        $this->forwardClose();
    }

    public function reset(): void
    {
        $this->flush();
        $this->forwardReset();
    }

    public function clear(): void
    {
        $this->items = [];
    }
}
