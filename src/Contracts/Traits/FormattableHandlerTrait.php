<?php

namespace Hobosoft\Library\Logger\Contracts\Traits;

use Closure;
use Hobosoft\Library\Logger\Contracts\Handlers\FormatterInterface;
use Hobosoft\Library\Logger\Formatters\PassthruFormatter;
use Hobosoft\Library\Logger\LogItem;

trait FormattableHandlerTrait
{
    /**
     * A Closure is a factory that is resolved on first use.
     */
    protected FormatterInterface|Closure|null $formatter = null;

    protected function formatRecord(LogItem $item): mixed
    {
        return $this->getFormatter()->format($item);
    }

    public function setFormatter(FormatterInterface|Closure $formatter): self
    {
        $this->formatter = $formatter;
        return $this;
    }

    public function getFormatter(): FormatterInterface
    {
        if ($this->formatter === null) {
            $this->formatter = $this->getDefaultFormatter();
        }
        if ($this->formatter instanceof Closure) {
            $this->formatter = ($this->formatter)();
        }
        return $this->formatter;
    }

    /**
     * Override this if passing items through unformatted is not a good default for your handler.
     */
    protected function getDefaultFormatter(): FormatterInterface
    {
        return new PassthruFormatter();
    }
}
