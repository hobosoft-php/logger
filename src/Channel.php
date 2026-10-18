<?php

namespace Hobosoft\Logger;

use Hobosoft\Logger\Contracts\ChannelInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\ProcessableInterface;
use Hobosoft\Logger\Contracts\LoggerInterface;
use Hobosoft\Logger\Contracts\LogLevel;
use Hobosoft\Logger\Contracts\Traits\ProcessableHandlerTrait;
use Hobosoft\Logger\Processors\ChannelProcessor;
use Psr\Log\AbstractLogger;

class Channel extends AbstractLogger implements ChannelInterface, ProcessableInterface
{
    use ProcessableHandlerTrait;

    private bool $isClosed = false;

    public function __construct(
        protected LoggerInterface $logger,
        protected string $name,
    ) {
        $this->pushProcessor(new ChannelProcessor($name));
    }

    public static function create(LoggerInterface $logger, string $name): ChannelInterface
    {
        return $logger->createChannel($name);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function isClosed(): bool
    {
        return $this->isClosed;
    }

    public function log($level, $message = '', array $context = []): void
    {
        if ($this->isClosed) {
            $this->logger->log(LogLevel::Notice, "Channel:  log channel '{$this->name}' is closed.");
            return;
        }
        $this->logger->log($this->processRecord(LogItem::create(LogLevel::normalize($level), (string) $message, $context)));
    }

    public function close(): void
    {
        $this->logger->closeChannel($this->name);
        $this->isClosed = true;
    }
}
