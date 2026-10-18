<?php

namespace Hobosoft\Logger\Contracts\Handlers;

use Hobosoft\Logger\Contracts\HandlerOptions\ClosableInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\FormattableInterface;

interface WriterInterface extends HandlerInterface, ClosableInterface, FormattableInterface
{
}
