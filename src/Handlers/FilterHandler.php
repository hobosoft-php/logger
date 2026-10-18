<?php

namespace Hobosoft\Logger\Handlers;

use Closure;
use Hobosoft\Logger\Contracts\HandlerOptions\CascadableOutputSingleInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\ClosableInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\FlushableInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\ResettableInterface;
use Hobosoft\Logger\Contracts\Handlers\FilterInterface;
use Hobosoft\Logger\Contracts\Traits\CascadeOutputSingleTrait;
use Hobosoft\Logger\Contracts\Traits\FilterableHandlerTrait;
use Hobosoft\Logger\LogItem;

/**
 * Forwards an item to its output destination only if every filter accepts it.
 */
class FilterHandler extends AbstractHandler implements CascadableOutputSingleInterface, FlushableInterface, ClosableInterface, ResettableInterface, FilterInterface
{
    use FilterableHandlerTrait;
    use CascadeOutputSingleTrait {
        CascadeOutputSingleTrait::__construct as __traitConstruct;
    }

    /**
     * @param FilterInterface|Closure|array<FilterInterface|Closure> $filters
     */
    public function __construct(
        string $name,
        FilterInterface|Closure|array $filters = [],
    ) {
        $this->__traitConstruct($name);
        foreach (is_array($filters) ? $filters : [$filters] as $filter) {
            $this->pushFilter($filter);
        }
    }

    public function handle(LogItem $item): bool
    {
        if ($this->accept($item) === false) {
            return false;
        }
        return $this->getOutputDestination()->handle($item);
    }
}
