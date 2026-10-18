<?php

namespace Hobosoft\Logger\Contracts\Traits;

use Hobosoft\Logger\Contracts\HandlerOptions\ClosableInterface;

trait CloseAwareTrait
{
    public function close(): void {
        if ($this->writer instanceof ClosableInterface) {
            $this->writer->close();
        }
        $this->closeChannels();
    }
}
