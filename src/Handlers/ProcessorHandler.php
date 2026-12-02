<?php

namespace Hobosoft\Library\Logger\Handlers;

use Closure;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\CascadableOutputSingleInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\ClosableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\FlushableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\ProcessableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\ResettableInterface;
use Hobosoft\Library\Logger\Contracts\Handlers\ProcessorInterface;
use Hobosoft\Library\Logger\Contracts\Traits\CascadeOutputSingleTrait;
use Hobosoft\Library\Logger\Contracts\Traits\ProcessableHandlerTrait;
use Hobosoft\Library\Logger\LogItem;

/**
 * Runs each item through its processors and forwards it to its output destination.
 */
class ProcessorHandler extends AbstractHandler implements CascadableOutputSingleInterface, FlushableInterface, ClosableInterface, ResettableInterface, ProcessableInterface
{
    use ProcessableHandlerTrait;
    use CascadeOutputSingleTrait {
        CascadeOutputSingleTrait::__construct as __traitConstruct;
    }

    /**
     * @param ProcessorInterface|Closure|array<ProcessorInterface|Closure> $processors
     */
    public function __construct(
        string $name,
        ProcessorInterface|Closure|array $processors = [],
    ) {
        $this->__traitConstruct($name);
        $this->pushProcessor($processors);
    }

    public function handle(LogItem $item): bool
    {
        $this->getOutputDestination()->handle($this->processRecord($item));
        return true;
    }

    public function flush(): void
    {
        $this->flushProcessors();
        $this->forwardFlush();
    }

    public function close(): void
    {
        $this->closeProcessors();
        $this->forwardClose();
    }

    public function reset(): void
    {
        $this->resetProcessors();
        $this->forwardReset();
    }
}
