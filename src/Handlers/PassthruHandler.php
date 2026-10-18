<?php

namespace Hobosoft\Logger\Handlers;

use Hobosoft\Logger\Contracts\HandlerOptions\CascadableOutputSingleInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\ClosableInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\FlushableInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\ResettableInterface;
use Hobosoft\Logger\Contracts\Traits\CascadeOutputSingleTrait;

/**
 * Forwards every item unchanged to its output destination.
 */
class PassthruHandler extends AbstractHandler implements CascadableOutputSingleInterface, FlushableInterface, ClosableInterface, ResettableInterface
{
    use CascadeOutputSingleTrait;
}
