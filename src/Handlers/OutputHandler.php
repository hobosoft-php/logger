<?php

namespace Hobosoft\Logger\Handlers;

use Hobosoft\Library\Logger\OutputInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\ClosableInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\FlushableInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\FormattableInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\ResettableInterface;
use Hobosoft\Logger\Contracts\Traits\FormattableHandlerTrait;
use Hobosoft\Logger\LogItem;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Formats each item and writes the resulting string to an output.
 *
 * The string is written with OUTPUT_RAW and without an extra newline: logger formatters already
 * include the line ending, and raw mode leaves the text untouched by console styling. The handler
 * does not open or close the output's stream.
 */
class OutputHandler extends AbstractHandler implements FormattableInterface, FlushableInterface, ClosableInterface, ResettableInterface
{
    use FormattableHandlerTrait;

    public function __construct(
        private OutputInterface $output,
    ) {
    }

    public function handle(LogItem $item): bool
    {
        $this->output->write((string) $this->formatRecord($item), false, OutputInterface::OUTPUT_RAW);
        return true;
    }

    public function getOutput(): OutputInterface
    {
        return $this->output;
    }

    public function flush(): void
    {
    }

    public function close(): void
    {
    }

    public function reset(): void
    {
    }
}
