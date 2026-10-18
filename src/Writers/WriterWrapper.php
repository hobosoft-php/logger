<?php

namespace Hobosoft\Logger\Writers;

use Closure;
use Hobosoft\Logger\Contracts\HandlerOptions\FlushableInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\ResettableInterface;
use Hobosoft\Logger\Contracts\Handlers\FormatterInterface;
use Hobosoft\Logger\Contracts\Handlers\WriterInterface;
use Hobosoft\Logger\LogItem;

/**
 * Decorates another writer, delegating everything to it.  Extend this to intercept items.
 */
abstract class WriterWrapper extends AbstractWriter
{
    public function __construct(
        protected WriterInterface $writer,
    ) {
    }

    public function getWrappedWriter(): WriterInterface
    {
        return $this->writer;
    }

    public function handle(LogItem $item): bool
    {
        return $this->writer->handle($item);
    }

    public function handleBatch(array $items): void
    {
        $this->writer->handleBatch($items);
    }

    public function setFormatter(FormatterInterface|Closure $formatter): self
    {
        $this->writer->setFormatter($formatter);
        return $this;
    }

    public function getFormatter(): FormatterInterface
    {
        return $this->writer->getFormatter();
    }

    public function flush(): void
    {
        if ($this->writer instanceof FlushableInterface) {
            $this->writer->flush();
        }
    }

    public function close(): void
    {
        $this->writer->close();
    }

    public function reset(): void
    {
        if ($this->writer instanceof ResettableInterface) {
            $this->writer->reset();
        }
    }
}
