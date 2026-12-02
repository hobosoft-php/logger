<?php

namespace Hobosoft\Library\Logger\Contracts\HandlerOptions;

use Closure;
use Hobosoft\Library\Logger\Contracts\Handlers\FormatterInterface;

/**
 * Formatters should only go on the tail end of a chain of handlers.
 */
interface FormattableInterface
{
    /**
     * Sets the formatter, or a Closure factory returning one.
     */
    public function setFormatter(FormatterInterface|Closure $formatter): self;

    public function getFormatter(): FormatterInterface;
}
