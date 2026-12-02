<?php

namespace Hobosoft\Library\Logger\Contracts\Handlers;

use Hobosoft\Library\Logger\Contracts\HandlerOptions\AcceptableInterface;
use Hobosoft\Library\Logger\LogItem;

interface FilterInterface extends AcceptableInterface
{
    public function accept(LogItem $item): bool;
}
