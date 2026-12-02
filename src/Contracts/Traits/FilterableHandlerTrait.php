<?php

namespace Hobosoft\Library\Logger\Contracts\Traits;

use Closure;
use Hobosoft\Library\Logger\Contracts\Handlers\FilterInterface;
use Hobosoft\Library\Logger\LogItem;

trait FilterableHandlerTrait
{
    /**
     * @var array<FilterInterface|Closure> Closures are factories that are resolved on first use.
     */
    protected array $filters = [];

    public function pushFilter(FilterInterface|Closure $filter): self
    {
        array_unshift($this->filters, $filter);
        return $this;
    }

    public function popFilter(): FilterInterface|Closure
    {
        if (\count($this->filters) === 0) {
            throw new \LogicException('You tried to pop from an empty filter stack.');
        }
        return array_shift($this->filters);
    }

    public function accept(LogItem $item): bool
    {
        foreach ($this->filters as $k => $filter) {
            if ($filter instanceof Closure) {
                $this->filters[$k] = ($filter = $filter());
            }
            if ($filter->accept($item) === false) {
                return false;
            }
        }
        return true;
    }
}
