# Extending the library

Each part of the cascade is defined by a small interface, so adding your own takes only a few lines.
For brevity, the examples import only the classes they extend or implement; add `use` statements
for any other library classes they mention, such as `Logger` or `ProcessorHandler`.

## Processors

Extend `AbstractProcessor` and implement `process()`. Return the item. To change the read-only
`level` or `message`, return a new `LogItem` instead.

```php
use Hobosoft\Library\Logger\LogItem;
use Hobosoft\Library\Logger\Processors\AbstractProcessor;

final class RequestIdProcessor extends AbstractProcessor
{
    public function __construct(private string $requestId) {}

    public function process(LogItem $item): LogItem
    {
        $item->context['request_id'] = $this->requestId;
        return $item;
    }
}

$logger = new Logger(new ProcessorHandler('enrich', [new RequestIdProcessor(bin2hex(random_bytes(4)))]));
```

A processor that implements `ResettableInterface`, `FlushableInterface` or `ClosableInterface` is
called when the lifecycle method reaches its `ProcessorHandler`. That suits processors with
per-request state.

### A PSR-3 placeholder processor

PSR-3 describes `{placeholder}` interpolation from context values. This processor adds it:

```php
use Hobosoft\Library\Logger\LogItem;
use Hobosoft\Library\Logger\Processors\AbstractProcessor;

final class PsrPlaceholderProcessor extends AbstractProcessor
{
    public function process(LogItem $item): LogItem
    {
        if (!str_contains($item->message, '{')) {
            return $item;
        }
        $replacements = [];
        foreach ($item->context as $key => $value) {
            if (is_scalar($value) || $value instanceof Stringable) {
                $replacements['{' . $key . '}'] = (string) $value;
            }
        }
        return LogItem::create($item->level, strtr($item->message, $replacements), $item->context);
    }
}

$handler = new ProcessorHandler('main', [new PsrPlaceholderProcessor()]);
$handler->setOutputDestination(
    (new OutputHandler(new StreamOutput(fopen('php://output', 'w'), decorated: false)))
        ->setFormatter(new LineFormatter())
);

(new Logger($handler))->info('User {user} logged in', ['user' => 'ana']);
// [0] INFO: default: User ana logged in {"user":"ana"}
```

## Filters

Implement `FilterInterface`:

```php
use Hobosoft\Library\Logger\Contracts\Handlers\FilterInterface;
use Hobosoft\Library\Logger\Contracts\LogLevel;
use Hobosoft\Library\Logger\LogItem;

final class NotDebugFilter implements FilterInterface
{
    public function accept(LogItem $item): bool
    {
        return $item->level !== LogLevel::Debug;
    }
}

final class ContextKeyFilter implements FilterInterface
{
    public function __construct(private string $key) {}

    public function accept(LogItem $item): bool
    {
        return array_key_exists($this->key, $item->context);
    }
}

$audit = new FilterHandler('audit-only', [new NotDebugFilter(), new ContextKeyFilter('actor')]);
```

## Formatters

Extend `AbstractFormatter`, set `$item->formatted` and return the item. This one writes
[JSON Lines](https://jsonlines.org/):

```php
use Hobosoft\Library\Logger\Formatters\AbstractFormatter;
use Hobosoft\Library\Logger\LogItem;

final class JsonLinesFormatter extends AbstractFormatter
{
    public function format(LogItem $item): LogItem
    {
        $item->formatted = json_encode($item->toArray(), JSON_UNESCAPED_SLASHES) . "\n";
        return $item;
    }
}

$logger = new Logger(
    (new OutputHandler(new StreamOutput(STDOUT, decorated: false)))->setFormatter(new JsonLinesFormatter())
);
$logger->info('Started', ['pid' => 1234]);
// {"level":200,"level_name":"INFO","message":"Started","context":{"pid":1234}}
```

To change the line layout instead, extend `LineFormatter` and override its `SIMPLE_FORMAT`
constant, or simply pass `format:` to the constructor.

## Output

Records leave the cascade through an [`OutputHandler`](output.md#outputhandler), which writes the
formatted string to any `Hobosoft\Library\Output\OutputInterface`. For a destination the output
library already has — a stream, the console, a buffer, or several outputs at once — construct that
class and pass it in. `BufferedOutput` keeps the text so a test can read it back:

```php
use Hobosoft\Library\Output\BufferedOutput;
use Hobosoft\Library\Logger\Formatters\LineFormatter;
use Hobosoft\Library\Logger\Handlers\OutputHandler;

$memory = new BufferedOutput(decorated: false);
$handler = (new OutputHandler($memory))->setFormatter(new LineFormatter(format: "%level_name%: %message%\n"));
$logger = new Logger($handler);
$logger->info('yes');

$memory->fetch();   // "INFO: yes\n"
```

To give an `OutputHandler` a different default formatter, subclass it and override
`getDefaultFormatter()`:

```php
protected function getDefaultFormatter(): FormatterInterface
{
    return new LineFormatter();
}
```

To send records somewhere else, implement `OutputInterface` (see the `hobosoft/output` package) and
pass that object to `OutputHandler`. `handle()` on the handler casts the formatted item to a string
and calls `write()` with `OUTPUT_RAW`.

## Handlers

A handler that passes items on should extend `AbstractHandler`, use `CascadeOutputSingleTrait` and
implement `CascadableOutputSingleInterface`. To take part in the lifecycle, also implement the
lifecycle interfaces; the trait provides `flush()`, `close()` and `reset()` methods that pass the
call on.

```php
use Hobosoft\Library\Logger\Contracts\HandlerOptions\CascadableOutputSingleInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\ClosableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\FlushableInterface;
use Hobosoft\Library\Logger\Contracts\HandlerOptions\ResettableInterface;
use Hobosoft\Library\Logger\Contracts\Traits\CascadeOutputSingleTrait;
use Hobosoft\Library\Logger\Handlers\AbstractHandler;
use Hobosoft\Library\Logger\LogItem;

/**
 * Passes on at most one item per second for each distinct message.
 */
final class RateLimitHandler extends AbstractHandler implements
    CascadableOutputSingleInterface, FlushableInterface, ClosableInterface, ResettableInterface
{
    use CascadeOutputSingleTrait;

    private array $lastSeen = [];

    public function handle(LogItem $item): bool
    {
        $now = time();
        if (($this->lastSeen[$item->message] ?? null) === $now) {
            return false;
        }
        $this->lastSeen[$item->message] = $now;
        return $this->getOutputDestination()->handle($item);
    }

    public function reset(): void
    {
        $this->lastSeen = [];
        $this->forwardReset();
    }
}
```

`CascadeOutputSingleTrait` defines a constructor taking an optional name. If you need your own
constructor, alias the trait's (see `ProcessorHandler`), or set `$this->name` directly. When you
override `flush()`, `close()` or `reset()`, call `forwardFlush()`, `forwardClose()` or
`forwardReset()` so the call keeps travelling down the cascade.

## Custom loggers

`Hobosoft\Library\Logger\Contracts\LoggerInterface` is the PSR-3 interface plus channel management:
`getChannel()`, `createChannel()`, `closeChannel()` and `getChannelNames()`. To reuse the channel
handling in your own logger class, use `Contracts\Traits\ChannelsTrait`. Add `FlushAwareTrait`,
`CloseAwareTrait` and `ResetAwareTrait` to get lifecycle methods that act on a `$writer` property
and on the channels.
