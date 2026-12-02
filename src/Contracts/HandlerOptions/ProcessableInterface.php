<?php

namespace Hobosoft\Library\Logger\Contracts\HandlerOptions;

use Closure;
use Hobosoft\Library\Logger\Contracts\Handlers\ProcessorInterface;

interface ProcessableInterface
{
    public function pushProcessor(ProcessorInterface|Closure|array $processor): self;
    public function popProcessor(): ProcessorInterface|Closure;
}
