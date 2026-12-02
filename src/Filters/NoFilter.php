<?php

namespace Hobosoft\Library\Logger\Filters;

use Hobosoft\Library\Logger\Contracts\Handlers\FilterInterface;
use Hobosoft\Library\Logger\LogItem;

class NoFilter implements FilterInterface
{
    public function accept(LogItem $item): bool
    {
        return true;
    }
}
