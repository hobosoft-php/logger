<?php

namespace Hobosoft\Logger\Contracts\Traits;

use Hobosoft\Logger\CascadeBuilder;
use Hobosoft\Logger\Contracts\HandlerOptions\ClosableInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\FlushableInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\ResettableInterface;
use Hobosoft\Logger\Contracts\Handlers\HandlerInterface;
use Hobosoft\Logger\LogItem;

trait CascadeOutputSingleTrait
{
    use CascadeNameTrait;

    protected ?HandlerInterface $outputDestination = null;

    public function isCascadeEnd(): bool
    {
        return ($this->outputDestination === null);
    }

    public function handle(LogItem $item): bool
    {
        if ($this->hasOutputDestination()) {
            return $this->getOutputDestination()->handle($item);
        }
        return false;
    }

    public function hasOutputDestination(): bool
    {
        return ($this->outputDestination !== null);
    }

    /**
     * Returns the next handler in the cascade, or a shared discarding handler if none has been set.
     */
    public function getOutputDestination(): HandlerInterface
    {
        return $this->outputDestination ?? CascadeBuilder::getNullHandler();
    }

    public function setOutputDestination(HandlerInterface $handler): HandlerInterface
    {
        return ($this->outputDestination = $handler);
    }

    /*
     * flush(), close() and reset() are forwarded down the cascade so that calling them on the
     * start of a cascade reaches every handler in it.  Classes may override them to add their own
     * behaviour, calling the forward*() helpers to keep propagating.
     */

    public function flush(): void
    {
        $this->forwardFlush();
    }

    public function close(): void
    {
        $this->forwardClose();
    }

    public function reset(): void
    {
        $this->forwardReset();
    }

    protected function forwardFlush(): void
    {
        if ($this->outputDestination instanceof FlushableInterface) {
            $this->outputDestination->flush();
        }
    }

    protected function forwardClose(): void
    {
        if ($this->outputDestination instanceof ClosableInterface) {
            $this->outputDestination->close();
        }
    }

    protected function forwardReset(): void
    {
        if ($this->outputDestination instanceof ResettableInterface) {
            $this->outputDestination->reset();
        }
    }
}
