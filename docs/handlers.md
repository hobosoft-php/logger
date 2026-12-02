# Handlers

Handlers are the steps of a cascade. Each implements
`Hobosoft\Library\Logger\Contracts\Handlers\HandlerInterface`:

```php
interface HandlerInterface
{
    public function handle(LogItem $item): bool;
    public function handleBatch(array $items): void;
}
```

Most handlers in `Hobosoft\Library\Logger\Handlers` also implement `CascadableOutputSingleInterface`, so each
has one output destination. `OutputHandler`, `GroupHandler` and `PhpErrorLogHandler` are ends of
the line; see [Output](output.md).

| Method                               | Description                                                                 |
|--------------------------------------|-----------------------------------------------------------------------------|
| `setOutputDestination($handler)`     | Sets the next step and returns it, so calls can be chained.                 |
| `getOutputDestination()`             | The next step, or the shared null handler if none is set.                   |
| `hasOutputDestination()`             | Whether a next step has been set.                                           |
| `isCascadeEnd()`                     | The opposite of `hasOutputDestination()`.                                   |
| `getName()` / `setName()`            | An optional name, useful for identifying steps.                             |
| `flush()` / `close()` / `reset()`    | Passed on to the next step (see [lifecycle](concepts.md#lifecycle-flush-close-and-reset)). |

Building a chain:

```php
use Hobosoft\Library\Output\StreamOutput;
use Hobosoft\Library\Logger\Handlers\OutputHandler;

$first = new ProcessorHandler('enrich', [new HostnameProcessor()]);
$first
    ->setOutputDestination(new FilterHandler('important', new LevelFilter(LogLevel::Notice)))
    ->setOutputDestination(new FormatterHandler('render', new LineFormatter()))
    ->setOutputDestination(new OutputHandler(new StreamOutput(STDOUT, decorated: false)));

$logger = new Logger($first);
```

## ProcessorHandler

Runs each item through its [processors](processors.md) and passes it on.

```php
use Hobosoft\Library\Logger\Handlers\ProcessorHandler;

new ProcessorHandler(
    string $name,
    ProcessorInterface|Closure|array $processors = [],
);
```

```php
$handler = new ProcessorHandler('enrich', [new HostnameProcessor(), new TagProcessor(['web'])]);
$handler->pushProcessor(new TimestampProcessor());
```

`ProcessorHandler` is also `ProcessableInterface`, so `Logger(showTimestamps: true)` pushes its
timestamp processor onto it directly. Its `flush()`, `close()` and `reset()` reach processors that
support them before being passed on. `handle()` always returns `true`.

## FilterHandler

Passes an item on only if every [filter](filters.md) accepts it. Rejected items make `handle()`
return `false`.

```php
use Hobosoft\Library\Logger\Handlers\FilterHandler;

new FilterHandler(
    string $name,
    FilterInterface|Closure|array $filters = [],
);
```

```php
$errors = new FilterHandler('errors', new LevelFilter(LogLevel::Error));
$errors->pushFilter(new ChannelFilter(['http'], excludeChannelsInArray: true));
```

| Method                  | Description                                                |
|-------------------------|------------------------------------------------------------|
| `pushFilter($filter)`   | Adds a filter or a lazy `Closure` factory.                 |
| `popFilter()`           | Removes and returns the most recently pushed filter.       |
| `accept(LogItem $item)` | Runs all filters. A `FilterHandler` is itself a filter.    |

A `FilterHandler` with no filters passes everything on.

## FormatterHandler

Formats each item with its [formatter](formatters.md) and passes it on. Later handlers that keep their
default `PassthruFormatter` write the result unchanged, so a single `FormatterHandler` can format for
several outputs.

```php
use Hobosoft\Library\Logger\Handlers\FormatterHandler;

new FormatterHandler(string $name, FormatterInterface|Closure $formatter);
```

```php
use Hobosoft\Library\Output\CombinedOutput;
use Hobosoft\Library\Output\StreamOutput;
use Hobosoft\Library\Logger\Handlers\OutputHandler;

$render = new FormatterHandler('render', new LineFormatter());
$log = fopen('/tmp/app.log', 'a');
$render->setOutputDestination(new OutputHandler(new CombinedOutput([
    new StreamOutput(STDOUT, decorated: false),
    new StreamOutput($log, decorated: false),
])));
```

`setFormatter()` and `getFormatter()` change or read the formatter later.

## PassthruHandler

Passes every item on unchanged. It is useful as a fixed entry point whose destination you swap
later.

```php
use Hobosoft\Library\Logger\Handlers\PassthruHandler;

$entry = new PassthruHandler('entry');
$logger = new Logger($entry);

$entry->setOutputDestination($stdout);   // at startup
$entry->setOutputDestination($file);     // later, e.g. after reading configuration
```

## AbstractHandler

`Hobosoft\Library\Logger\Handlers\AbstractHandler` provides `handleBatch()`, which calls `handle()` for each
item. Extend it, and add `CascadeOutputSingleTrait` if your handler passes items on. See
[Extending the library](extending.md#handlers).
