<?php

namespace Hobosoft\Logger\Writers;

use Hobosoft\Logger\Contracts\HandlerOptions\CascadableOutputSingleInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\FlushableInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\ResettableInterface;
use Hobosoft\Logger\Contracts\Handlers\WriterInterface;
use Hobosoft\Logger\Contracts\Traits\CascadeOutputSingleTrait;
use Hobosoft\Logger\Contracts\Traits\FormattableHandlerTrait;
use Hobosoft\Logger\Handlers\AbstractHandler;

abstract class AbstractWriter extends AbstractHandler implements WriterInterface, CascadableOutputSingleInterface, FlushableInterface, ResettableInterface
{
    use FormattableHandlerTrait;
    use CascadeOutputSingleTrait;
}
