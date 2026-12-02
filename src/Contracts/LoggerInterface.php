<?php

namespace Hobosoft\Library\Logger\Contracts;

use Psr\Log\LoggerInterface as PsrLoggerInterface;

interface LoggerInterface extends PsrLoggerInterface
{
    public function getChannel(string $name): ChannelInterface;
    public function createChannel(string $name): ChannelInterface;
    public function closeChannel(string $name): void;
    public function getChannelNames(): array;
}
