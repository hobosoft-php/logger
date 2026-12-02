<?php

namespace Hobosoft\Library\Logger\Handlers;

use Closure;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\CascadableOutputSingleInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\ClosableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\FlushableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\FormattableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\ResettableInterface;
use Hobosoft\Library\Logger\Contracts\Handlers\FormatterInterface;
use Hobosoft\Library\Logger\Contracts\Traits\CascadeOutputSingleTrait;
use Hobosoft\Library\Logger\Contracts\Traits\FormattableHandlerTrait;
use Hobosoft\Library\Logger\LogItem;

/**
 * Formats each item and forwards it to its output destination.
 */
class FormatterHandler extends AbstractHandler implements CascadableOutputSingleInterface, FlushableInterface, ClosableInterface, ResettableInterface, FormattableInterface
{
    use FormattableHandlerTrait;
    use CascadeOutputSingleTrait {
        CascadeOutputSingleTrait::__construct as __traitConstruct;
    }

    public function __construct(
        string $name,
        FormatterInterface|Closure $formatter,
    ) {
        $this->__traitConstruct($name);
        $this->setFormatter($formatter);
    }

    public function handle(LogItem $item): bool
    {
        return $this->getOutputDestination()->handle($this->formatRecord($item));
    }
}
