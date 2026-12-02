<?php

namespace Hobosoft\Library\Logger\Handlers;

use Closure;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\CascadableOutputSingleInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\ClosableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\FlushableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\ResettableInterface;
use Hobosoft\Library\Logger\Contracts\Handlers\FilterInterface;
use Hobosoft\Library\Logger\Contracts\Traits\CascadeOutputSingleTrait;
use Hobosoft\Library\Logger\Contracts\Traits\FilterableHandlerTrait;
use Hobosoft\Library\Logger\LogItem;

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
