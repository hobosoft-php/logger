<?php

namespace Hobosoft\Logger;

use Closure;
use Hobosoft\Library\Output\OutputInterface;
use Hobosoft\Library\Output\StreamOutput;
use Hobosoft\Logger\Contracts\HandlerOptions\ClosableInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\FlushableInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\ProcessableInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\ResettableInterface;
use Hobosoft\Logger\Contracts\Handlers\HandlerInterface;
use Hobosoft\Logger\Contracts\LoggerInterface;
use Hobosoft\Logger\Contracts\LogLevel;
use Hobosoft\Logger\Contracts\Traits\ChannelsTrait;
use Hobosoft\Logger\Contracts\Traits\CloseAwareTrait;
use Hobosoft\Logger\Contracts\Traits\FlushAwareTrait;
use Hobosoft\Logger\Contracts\Traits\ResetAwareTrait;
use Hobosoft\Logger\Exceptions\InvalidArgumentException;
use Hobosoft\Logger\Formatters\LineFormatter;
use Hobosoft\Logger\Handlers\OutputHandler;
use Hobosoft\Logger\Handlers\ProcessorHandler;
use Hobosoft\Logger\Processors\TimestampProcessor;
use Psr\Log\AbstractLogger as PsrAbstractLogger;
use Psr\Log\LoggerInterface as PsrLoggerInterface;

class Logger extends PsrAbstractLogger implements LoggerInterface, ResettableInterface, FlushableInterface, ClosableInterface
{
    use ChannelsTrait, ResetAwareTrait, FlushAwareTrait, CloseAwareTrait;

    protected HandlerInterface $writer;

    /**
     * @param HandlerInterface|OutputInterface|Closure|null $writer The handler at the start of the cascade,
     *        an output wrapped in an OutputHandler with a LineFormatter, or a factory receiving this
     *        logger and returning either. Defaults to writing each item to php://output with a LineFormatter.
     */
    public function __construct(
        HandlerInterface|OutputInterface|Closure|null $writer = null,
        protected bool $showTimestamps = false,
    ) {
        if ($writer instanceof Closure) {
            $writer = $writer($this);
        }
        if ($writer instanceof OutputInterface) {
            $writer = (new OutputHandler($writer))->setFormatter(new LineFormatter());
        }
        if ($writer === null) {
            $writer = new ProcessorHandler('logger_processor');
            $writer->setOutputDestination(
                (new OutputHandler(new StreamOutput(fopen('php://output', 'w'), decorated: false)))
                    ->setFormatter(new LineFormatter())
            );
        }
        if (!$writer instanceof HandlerInterface) {
            throw new InvalidArgumentException('The Logger writer factory must return a ' . HandlerInterface::class . ' or ' . OutputInterface::class . ' instance.');
        }
        if ($writer instanceof CascadeBuilder && $writer->isImitating() === false) {
            $writer->imitate(new ProcessorHandler('logger_processor'));
        }
        if ($this->showTimestamps) {
            $writer = $this->addTimestamps($writer);
        }
        $this->writer = $writer;
    }

    public function __destruct()
    {
        $this->flush();
        $this->close();
    }

    public function getWriter(): HandlerInterface
    {
        return $this->writer;
    }

    public function asPsrLogger(): PsrLoggerInterface
    {
        return $this;
    }

    public function log($level, $message = '', array $context = []): void
    {
        if ($level instanceof LogItem) {
            $item = $level;
        } elseif ($level instanceof LogLevel || is_string($level) || is_int($level)) {
            $item = LogItem::create(LogLevel::normalize($level), (string) $message, $context);
        } else {
            throw new InvalidArgumentException('$level is expected to be a string, int, ' . LogLevel::class . ' or ' . LogItem::class . ' instance');
        }
        $this->writer->handle(clone $item);
    }

    private function addTimestamps(HandlerInterface $writer): HandlerInterface
    {
        if ($writer instanceof ProcessableInterface || $writer instanceof CascadeBuilder) {
            $writer->pushProcessor(new TimestampProcessor());
            return $writer;
        }
        $processor = new ProcessorHandler('logger_processor', [new TimestampProcessor()]);
        $processor->setOutputDestination($writer);
        return $processor;
    }
}
