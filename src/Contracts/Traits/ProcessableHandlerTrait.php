<?php

namespace Hobosoft\Library\Logger\Contracts\Traits;

use Closure;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\ClosableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\FlushableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\ResettableInterface;
use Hobosoft\Library\Logger\Contracts\Handlers\ProcessorInterface;
use Hobosoft\Library\Logger\LogItem;

trait ProcessableHandlerTrait
{
    /**
     * Processors run most-recently-pushed first.
     *
     * @var array<ProcessorInterface|Closure> Closures are factories that are resolved on first use.
     */
    protected array $processors = [];

    protected function processRecord(LogItem $item): LogItem
    {
        foreach ($this->processors as $k => $processor) {
            if ($processor instanceof Closure) {
                $this->processors[$k] = ($processor = $processor());
            }
            $item = $processor->process($item);
        }
        return $item;
    }

    /**
     * @param ProcessorInterface|Closure|array<ProcessorInterface|Closure> $processor
     */
    public function pushProcessor(ProcessorInterface|Closure|array $processor): self
    {
        foreach (is_array($processor) ? $processor : [$processor] as $p) {
            array_unshift($this->processors, $p);
        }
        return $this;
    }

    public function popProcessor(): ProcessorInterface|Closure
    {
        if (\count($this->processors) === 0) {
            throw new \LogicException('You tried to pop from an empty processor stack.');
        }
        return array_shift($this->processors);
    }

    protected function resetProcessors(): void
    {
        foreach ($this->processors as $processor) {
            if ($processor instanceof ResettableInterface) {
                $processor->reset();
            }
        }
    }

    protected function flushProcessors(): void
    {
        foreach ($this->processors as $processor) {
            if ($processor instanceof FlushableInterface) {
                $processor->flush();
            }
        }
    }

    protected function closeProcessors(): void
    {
        foreach ($this->processors as $processor) {
            if ($processor instanceof ClosableInterface) {
                $processor->close();
            }
        }
    }
}
