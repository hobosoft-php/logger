# Core concepts

## Log items

Every log call becomes a `Hobosoft\Library\Logger\LogItem`:

```php
// Simplified outline of the class
class LogItem implements ArrayAccess
{
    public readonly LogLevel $level;   // severity
    public readonly string $message;   // the message text
    public array $context = [];        // arbitrary data; processors add to it
    public ?string $formatted = null;  // set by formatters
}
```

`level` and `message` are read-only; `context` and `formatted` can change as the item moves through
the cascade.

```php
use Hobosoft\Library\Logger\Contracts\LogLevel;
use Hobosoft\Library\Logger\LogItem;

$item = LogItem::create(LogLevel::Warning, 'Disk space low', ['free_mb' => 120]);

$item->toArray();
// ['level' => 300, 'level_name' => 'WARNING', 'message' => 'Disk space low', 'context' => ['free_mb' => 120]]

(string) $item;       // "WARNING:  Disk space low" (or $item->formatted, once a formatter has set it)
$item['message'];     // ArrayAccess to the properties: "Disk space low"
```

`OutputHandler` turns an item into text by casting it to a string. That gives the formatter's
output, or the `LEVEL:  message` fallback if nothing formatted it.

You can log a `LogItem` directly, which is how channels pass records to their logger:

```php
$logger->log(LogItem::create(LogLevel::Debug, 'Built by hand'));
```

The logger always hands a **clone** of the item to the cascade, so your instance is never modified.

## Log levels

`Hobosoft\Library\Logger\Contracts\LogLevel` is an integer-backed enum with the eight PSR-3 / RFC 5424
severities:

| Case        | Value | PSR-3 name  |
|-------------|-------|-------------|
| `Debug`     | 100   | `debug`     |
| `Info`      | 200   | `info`      |
| `Notice`    | 250   | `notice`    |
| `Warning`   | 300   | `warning`   |
| `Error`     | 400   | `error`     |
| `Critical`  | 500   | `critical`  |
| `Alert`     | 550   | `alert`     |
| `Emergency` | 600   | `emergency` |

Anywhere a level is accepted, you can pass the enum, its integer value, or its PSR-3 name in any
letter case:

```php
LogLevel::fromMixed('WARNING');   // LogLevel::Warning
LogLevel::fromMixed(400);         // LogLevel::Error
LogLevel::fromMixed(LogLevel::Info);

LogLevel::fromPsr('notice');      // exact PSR-3 name; UnhandledMatchError otherwise
LogLevel::fromString('Notice');   // case-insensitive
LogLevel::fromInt(123);           // null for unknown values
LogLevel::fromMixed(123);         // throws ValueError
```

Converting and comparing:

```php
LogLevel::Error->toPsr();                          // "error"
LogLevel::Error->getName();                        // "ERROR"

LogLevel::Error->isHigherThan(LogLevel::Warning);  // true
LogLevel::Debug->isLowerThan(LogLevel::Info);      // true
LogLevel::Warning->includes(LogLevel::Critical);   // true: Critical is at or above Warning
LogLevel::Warning->includes(LogLevel::Info);       // false
```

## The cascade

A logger owns one **handler**, the start of a cascade. Each handler does one job and then passes
the item on to its **output destination**, the next handler:

```text
Logger ──▶ ProcessorHandler ──▶ FilterHandler ──▶ FormatterHandler ──▶ OutputHandler
           (add timestamp)      (errors only)     (render line)        (write the string)
```

You connect handlers with `setOutputDestination()`, which returns the handler you passed in:

```php
use Hobosoft\Library\Output\StreamOutput;
use Hobosoft\Library\Logger\Contracts\LogLevel;
use Hobosoft\Library\Logger\Filters\LevelFilter;
use Hobosoft\Library\Logger\Formatters\LineFormatter;
use Hobosoft\Library\Logger\Handlers\FilterHandler;
use Hobosoft\Library\Logger\Handlers\OutputHandler;
use Hobosoft\Library\Logger\Handlers\ProcessorHandler;
use Hobosoft\Library\Logger\Logger;
use Hobosoft\Library\Logger\Processors\HostnameProcessor;

$start = new ProcessorHandler('enrich', [new HostnameProcessor()]);
$start
    ->setOutputDestination(new FilterHandler('errors', new LevelFilter(LogLevel::Error)))
    ->setOutputDestination(
        (new OutputHandler(new StreamOutput(fopen('php://output', 'w'), decorated: false)))
            ->setFormatter(new LineFormatter())
    );

$logger = new Logger($start);
```

Handlers do the work of a cascade:

- **[Handlers](handlers.md)** transform or gate items and pass them along: `ProcessorHandler`,
  `FilterHandler`, `FormatterHandler` and `PassthruHandler`.
- **[Output](output.md)** is the end of the line. `OutputHandler` writes the formatted string to an
  `OutputInterface`. `BufferHandler` and `GroupHandler` stay in the cascade when one branch needs
  different treatment from another.

Handlers delegate to helper objects:

- **[Processors](processors.md)** change an item, usually by adding context.
- **[Filters](filters.md)** accept or reject an item.
- **[Formatters](formatters.md)** render an item into its `formatted` string.

A handler with no output destination reports a shared discarding handler
(`CascadeBuilder::getNullHandler()`), which writes to a `NullOutput`.

### Return values

`HandlerInterface::handle()` returns `true` if the item was handled. A `FilterHandler` returns
`false` for items it rejects, and an unconnected handler returns `false`. `handleBatch(array
$items)` handles several items at once; `BufferHandler` uses it to pass on its buffer.

## Lifecycle: flush, close and reset

Handlers can hold buffered items, so the cascade supports three lifecycle operations. Calling one
on the logger passes it down the whole cascade and to every channel:

| Method    | Interface             | Meaning                                                                                  |
|-----------|-----------------------|------------------------------------------------------------------------------------------|
| `flush()` | `FlushableInterface`  | Write out anything buffered (for example a `BufferHandler`).                             |
| `close()` | `ClosableInterface`   | Flush and release resources the handler owns. Safe to call twice. Streams stay open.    |
| `reset()` | `ResettableInterface` | Return to a clean state between jobs or requests.                                        |

```php
$logger->flush();   // e.g. after a batch of work
$logger->reset();   // e.g. between jobs in a long-running worker
$logger->close();   // e.g. at shutdown
```

When a `Logger` is destroyed it calls `flush()` and then `close()` itself, so buffered records are
not lost at the end of a script.

`close()` on the logger also closes every channel; see
[Logger and channels](logger-and-channels.md#closing-channels).

## Lazy factories

Wherever a processor, filter or formatter is accepted, you can pass a `Closure` that returns one
instead. The closure is called the first time the object is needed and the result is reused, which
keeps setup cheap for parts of the cascade that are rarely used:

```php
$handler = new ProcessorHandler('enrich', fn() => new HostnameProcessor());
$output->setFormatter(fn() => new LineFormatter(maxLevelNameLength: 4));
```
