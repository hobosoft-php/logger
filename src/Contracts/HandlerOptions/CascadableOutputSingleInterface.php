<?php

namespace Hobosoft\Library\Logger\Contracts\HandlerOptions;

use Hobosoft\Library\Logger\Contracts\Handlers\HandlerInterface;

interface CascadableOutputSingleInterface extends HandlerInterface
{
    public function isCascadeEnd(): bool;
    public function hasOutputDestination(): bool;
    public function getOutputDestination(): HandlerInterface;
    public function setOutputDestination(HandlerInterface $handler): HandlerInterface;
}
