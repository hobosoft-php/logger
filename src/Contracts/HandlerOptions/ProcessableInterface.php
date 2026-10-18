<?php

namespace Hobosoft\Logger\Contracts\HandlerOptions;

use Closure;
use Hobosoft\Logger\Contracts\Handlers\ProcessorInterface;

interface ProcessableInterface
{
    public function pushProcessor(ProcessorInterface|Closure|array $processor): self;
    public function popProcessor(): ProcessorInterface|Closure;
}
