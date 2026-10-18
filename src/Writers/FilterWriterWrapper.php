<?php

namespace Hobosoft\Logger\Writers;

use Closure;
use Hobosoft\Logger\Contracts\Handlers\FilterInterface;
use Hobosoft\Logger\Contracts\Handlers\WriterInterface;
use Hobosoft\Logger\LogItem;

/**
 * Only passes items accepted by the filter on to the wrapped writer.
 */
class FilterWriterWrapper extends WriterWrapper
{
    /**
     * @param FilterInterface|Closure $filter A filter, or a factory that returns one on first use.
     */
    public function __construct(
        WriterInterface $writer,
        protected FilterInterface|Closure $filter,
    ) {
        parent::__construct($writer);
    }

    public function handle(LogItem $item): bool
    {
        return $this->getFilter()->accept($item) && parent::handle($item);
    }

    public function handleBatch(array $items): void
    {
        parent::handleBatch(array_values(array_filter($items, $this->getFilter()->accept(...))));
    }

    private function getFilter(): FilterInterface
    {
        if ($this->filter instanceof Closure) {
            $filter = ($this->filter)();
            if (!$filter instanceof FilterInterface) {
                throw new \RuntimeException('The factory Closure should return a ' . FilterInterface::class);
            }
            $this->filter = $filter;
        }
        return $this->filter;
    }
}
