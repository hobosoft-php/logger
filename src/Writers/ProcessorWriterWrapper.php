<?php

namespace Hobosoft\Logger\Writers;

use Closure;
use Hobosoft\Logger\Contracts\HandlerOptions\ProcessableInterface;
use Hobosoft\Logger\Contracts\Handlers\ProcessorInterface;
use Hobosoft\Logger\Contracts\Handlers\WriterInterface;
use Hobosoft\Logger\Contracts\Traits\ProcessableHandlerTrait;
use Hobosoft\Logger\LogItem;

/**
 * Runs items through its processors before passing them on to the wrapped writer.
 */
class ProcessorWriterWrapper extends WriterWrapper implements ProcessableInterface
{
    use ProcessableHandlerTrait;

    /**
     * @param ProcessorInterface|Closure|array<ProcessorInterface|Closure> $processors
     */
    public function __construct(
        WriterInterface $writer,
        ProcessorInterface|Closure|array $processors = [],
    ) {
        parent::__construct($writer);
        $this->pushProcessor($processors);
    }

    public function handle(LogItem $item): bool
    {
        return parent::handle($this->processRecord($item));
    }

    public function handleBatch(array $items): void
    {
        parent::handleBatch(array_map($this->processRecord(...), $items));
    }

    public function reset(): void
    {
        $this->resetProcessors();
        parent::reset();
    }
}
