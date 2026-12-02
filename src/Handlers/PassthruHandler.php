<?php

namespace Hobosoft\Library\Logger\Handlers;

use Hobosoft\Library\Logger\Contracts\HandlerOptions\CascadableOutputSingleInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\ClosableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\FlushableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\ResettableInterface;
use Hobosoft\Library\Logger\Contracts\Traits\CascadeOutputSingleTrait;

/**
 * Forwards every item unchanged to its output destination.
 */
class PassthruHandler extends AbstractHandler implements CascadableOutputSingleInterface, FlushableInterface, ClosableInterface, ResettableInterface
{
    use CascadeOutputSingleTrait;
}
