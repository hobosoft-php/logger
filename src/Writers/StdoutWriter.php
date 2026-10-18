<?php

namespace Hobosoft\Logger\Writers;

class StdoutWriter extends StreamWriter
{
    public function __construct(?string $name = null)
    {
        parent::__construct('php://stdout', $name);
    }
}
