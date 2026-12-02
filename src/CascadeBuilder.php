<?php

namespace Hobosoft\Library\Logger;

use BadMethodCallException;
use Hobosoft\Library\Output\NullOutput;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\CascadableOutputSingleInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\ClosableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\FlushableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\ResettableInterface;
use Hobosoft\Library\Logger\Contracts\Handlers\FilterInterface;
use Hobosoft\Library\Logger\Contracts\Handlers\FormatterInterface;
use Hobosoft\Library\Logger\Contracts\Handlers\HandlerInterface;
use Hobosoft\Library\Logger\Contracts\Handlers\ProcessorInterface;
use Hobosoft\Library\Logger\Exceptions\InvalidArgumentException;
use Hobosoft\Library\Logger\Handlers\AbstractHandler;
use Hobosoft\Library\Logger\Handlers\OutputHandler;

/**
 * Stands in for ("imitates") the handler at the start of a cascade, forwarding handle() and any
 * other method calls to it, and keeps a named registry of the parts used to build the cascade.
 */
class CascadeBuilder extends AbstractHandler implements HandlerInterface, FlushableInterface, ClosableInterface, ResettableInterface
{
    const string IMITATE_HANDLER_NAME = 'imitation_target';

    private static ?OutputHandler $nullHandler = null;
    private ?HandlerInterface $imitateHandler = null;

    /** @var array<string, array{name: string, type: string, instance: object}> */
    protected array $handlers = [];

    /**
     * The shared handler unconnected cascade steps report as their destination. It discards every item.
     */
    public static function getNullHandler(): OutputHandler
    {
        return self::$nullHandler ??= new OutputHandler(new NullOutput());
    }

    public function handle(LogItem $item): bool
    {
        return $this->imitateHandler?->handle($item) ?? false;
    }

    public function flush(): void
    {
        if ($this->imitateHandler instanceof FlushableInterface) {
            $this->imitateHandler->flush();
        }
    }

    public function close(): void
    {
        if ($this->imitateHandler instanceof ClosableInterface) {
            $this->imitateHandler->close();
        }
    }

    public function reset(): void
    {
        if ($this->imitateHandler instanceof ResettableInterface) {
            $this->imitateHandler->reset();
        }
    }

    public function __call(string $name, array $arguments): mixed
    {
        if ($this->imitateHandler === null) {
            throw new BadMethodCallException("Cannot call method {$name}, imitation has not been enabled yet.");
        }
        if (!method_exists($this->imitateHandler, $name)) {
            throw new BadMethodCallException("Method {$name} does not exist in class '" . get_class($this->imitateHandler) . "'.");
        }
        return $this->imitateHandler->$name(...$arguments);
    }

    /**
     * @param HandlerInterface|class-string<HandlerInterface> $handler
     */
    public function imitate(HandlerInterface|string $handler): self
    {
        $this->imitateHandler = is_string($handler) ? new $handler(self::IMITATE_HANDLER_NAME) : $handler;
        return $this;
    }

    public function isImitating(): bool
    {
        return $this->imitateHandler !== null;
    }

    public function getImitatedHandler(): ?HandlerInterface
    {
        return $this->imitateHandler;
    }

    /**
     * Registers a cascade part under a name, instantiating it with that name if a class name is given.
     *
     * @return HandlerInterface|FormatterInterface|ProcessorInterface|FilterInterface
     */
    public function add(string $name, object|string $obj): object
    {
        $obj = is_string($obj) ? new $obj($name) : $obj;
        $type = match (true) {
            $obj instanceof ProcessorInterface => 'processor',
            $obj instanceof FormatterInterface => 'formatter',
            $obj instanceof FilterInterface => 'filter',
            $obj instanceof HandlerInterface => 'handler',
            default => throw new InvalidArgumentException('Invalid class type passed to ' . __METHOD__ . ': ' . get_class($obj)),
        };
        $this->handlers[$name] = [
            'name' => $name,
            'type' => $type,
            'instance' => $obj,
        ];
        return $obj;
    }

    public function get(string $name): ?object
    {
        return $this->handlers[$name]['instance'] ?? null;
    }

    /**
     * Follows the cascade from the imitated handler and returns the last handler in it.
     */
    public function getCascadeEnd(): ?HandlerInterface
    {
        $handler = $this->imitateHandler;
        while ($handler instanceof CascadableOutputSingleInterface && $handler->hasOutputDestination()) {
            $handler = $handler->getOutputDestination();
        }
        return $handler;
    }
}
