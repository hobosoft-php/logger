<?php

namespace Hobosoft\Library\Logger\Contracts\Traits;

use Hobosoft\Library\Logger\Contracts\HandlerOptions\ResettableInterface;

trait ResetAwareTrait
{
    public function reset(): void {
        if ($this->writer instanceof ResettableInterface) {
            $this->writer->reset();
        }
        $this->resetChannels();
    }
}
