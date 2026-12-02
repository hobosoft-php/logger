<?php

namespace Hobosoft\Library\Logger\Contracts;

use Hobosoft\Library\Logger\Contracts\HandlerOptions\ClosableInterface;
use Psr\Log\LoggerInterface as PsrLoggerInterface;

interface ChannelInterface extends PsrLoggerInterface, ClosableInterface
{
}
