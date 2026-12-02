<?php

namespace Hobosoft\Library\Logger\Handlers;

use Hobosoft\Library\Output\OutputInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\ClosableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\FlushableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\FormattableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\ResettableInterface;
use Hobosoft\Library\Logger\Contracts\Traits\FormattableHandlerTrait;
use Hobosoft\Library\Logger\LogItem;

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
