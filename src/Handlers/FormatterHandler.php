<?php

namespace Hobosoft\Logger\Handlers;

use Closure;
use Hobosoft\Logger\Contracts\HandlerOptions\CascadableOutputSingleInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\ClosableInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\FlushableInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\FormattableInterface;
use Hobosoft\Logger\Contracts\HandlerOptions\ResettableInterface;
use Hobosoft\Logger\Contracts\Handlers\FormatterInterface;
use Hobosoft\Logger\Contracts\Traits\CascadeOutputSingleTrait;
use Hobosoft\Logger\Contracts\Traits\FormattableHandlerTrait;
use Hobosoft\Logger\LogItem;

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
