<?php

namespace Hobosoft\Logger\Contracts\HandlerOptions;

use Hobosoft\Logger\Contracts\Handlers\HandlerInterface;

interface CascadableOutputSingleInterface extends HandlerInterface
{
    public function isCascadeEnd(): bool;
    public function hasOutputDestination(): bool;
    public function getOutputDestination(): HandlerInterface;
    public function setOutputDestination(HandlerInterface $handler): HandlerInterface;
}
