# Output

A cascade ends by writing a formatted record somewhere. [`OutputHandler`](#outputhandler) does that
write: it formats the item and sends the string to an
[`OutputInterface`](https://github.com/hobosoft/output) from `hobosoft/output`. The output classes
deliver bytes. A few logger handlers still do work that library cannot: batching records, fanning
a record out to branches that each treat it differently, and calling `error_log()`.

`OutputHandler` writes with `OutputInterface::OUTPUT_RAW` and does not add a newline. The logger
formatter owns the text, including its trailing newline, and raw mode leaves that text untouched
by console styling.

You open every stream yourself, and you close it. `close()` on the logger does not `fclose` it,
and a path is not opened for you.

| Destination | `hobosoft/output` class |
|-------------|-------------------------|
| PHP's output buffer (`php://output`) | `StreamOutput` |
| Standard output | `StreamOutput` on `STDOUT`, or `ConsoleOutput` |
| Standard error | `StreamOutput` on `STDERR`, or `ConsoleOutput::getErrorOutput()` |
| A file or any other stream | `StreamOutput` |
| Nowhere | `NullOutput` |
| The same text, several places | `CombinedOutput` |
| A string you can read back | `BufferedOutput` |

```php
use Hobosoft\Library\Output\StreamOutput;
use Hobosoft\Library\Logger\Formatters\LineFormatter;
use Hobosoft\Library\Logger\Handlers\OutputHandler;

$stdout = (new OutputHandler(new StreamOutput(STDOUT, decorated: false)))
    ->setFormatter(new LineFormatter());
```

`new Logger()` writes to `php://output`, which PHP's output buffer captures:

```php
$logger = new Logger();
```

Pass an `OutputInterface` and the logger wraps it in an `OutputHandler` with a `LineFormatter`:

```php
$logger = new Logger(new StreamOutput(STDOUT, decorated: false));
```

For a CLI program that also wants standard error, use `ConsoleOutput`. Its `getErrorOutput()` is
the stderr stream.

## OutputHandler

```php
use Hobosoft\Library\Logger\Handlers\OutputHandler;

new OutputHandler(OutputInterface $output);
```

| Method | Description |
|--------|-------------|
| `setFormatter()` / `getFormatter()` | The logger formatter. The default is `PassthruFormatter`. A `Closure` is resolved once. |
| `getOutput()` | The `OutputInterface` given to the constructor. |
| `flush()` / `close()` / `reset()` | No-ops. `StreamOutput` flushes on every write, and the stream stays open. |

An `OutputHandler` uses a `PassthruFormatter` until you set another one. A passthru item is written
as `LEVEL:  message` with no newline, so call `setFormatter()` when you want a line.

## Same text, several outputs

`CombinedOutput` writes one string to each output. Use it when every destination should receive the
same formatted line:

```php
use Hobosoft\Library\Output\CombinedOutput;
use Hobosoft\Library\Output\StreamOutput;

$log = fopen('/var/log/myapp/app.log', 'a');

$logger = new Logger(new CombinedOutput([
    new StreamOutput(STDOUT, decorated: false),
    new StreamOutput($log, decorated: false),
]));
```

The directory must already exist. Nothing in the logger creates it.

## NullOutput

`NullOutput` discards everything. Handlers with no destination report a shared one, wrapped in an
`OutputHandler` (`CascadeBuilder::getNullHandler()`). Pass one yourself to silence a logger:

```php
use Hobosoft\Library\Output\NullOutput;

$logger = new Logger(new NullOutput());
```

## BufferedOutput

`BufferedOutput` keeps the written text in memory. `fetch()` returns it and clears the buffer.
This is the formatted string, not the `LogItem`s. To keep the records themselves, use
[`BufferHandler`](#bufferhandler).

```php
use Hobosoft\Library\Output\BufferedOutput;

$buffer = new BufferedOutput(decorated: false);
$logger = new Logger($buffer);
$logger->info('hello');

$buffer->fetch();
// [0] INFO: default: hello \n
```

## BufferHandler

Collects formatted items and passes them to its output destination as one batch (with
`handleBatch()`) when:

- `flush()` is called, including through `$logger->flush()`;
- it holds `maxLines` items (default 1000);
- `close()` or `reset()` is called, including when the logger is destroyed.

```php
use Hobosoft\Library\Logger\Handlers\BufferHandler;

new BufferHandler(string $name, int $maxLines = 1000);
```

```php
$buffer = new BufferHandler('buffer', maxLines: 100);
$buffer->setOutputDestination(
    (new OutputHandler(new StreamOutput(fopen('php://output', 'w'), decorated: false)))
        ->setFormatter(new LineFormatter())
);

$logger = new Logger($buffer);
$logger->info('one');
$logger->info('two');   // nothing written yet

$logger->flush();
```

Without an output destination, a `BufferHandler` keeps the most recent `maxLines` items:

```php
$recent = new BufferHandler('recent', maxLines: 50);
$logger = new Logger($recent);

foreach ($recent->getItems() as $item) {
    echo $item->message, "\n";
}
$recent->clear();
```

| Method | Description |
|--------|-------------|
| `getItems()` | The buffered `LogItem`s, oldest first. |
| `clear()` | Discards the buffer without sending it. |

The buffer formats items with its own formatter as they arrive.

## GroupHandler

Sends a clone of every item to each handler. `handle()` returns `true` if at least one of them
handled the item. `flush()`, `close()` and `reset()` reach every handler that supports them.

Use a group when the branches are not identical: a different formatter, or a
[`FilterHandler`](handlers.md#filterhandler) / [`ProcessorHandler`](handlers.md#processorhandler)
in front of one destination. `CombinedOutput` cannot do that, because it only sees the string.

```php
use Hobosoft\Library\Logger\Contracts\LogLevel;
use Hobosoft\Library\Logger\Filters\LevelFilter;
use Hobosoft\Library\Logger\Handlers\FilterHandler;
use Hobosoft\Library\Logger\Handlers\GroupHandler;

$stderr = (new OutputHandler(new StreamOutput(STDERR, decorated: false)))
    ->setFormatter(new LineFormatter());
$errors = new FilterHandler('errors', new LevelFilter(LogLevel::Error));
$errors->setOutputDestination($stderr);

$logger = new Logger(new GroupHandler([
    (new OutputHandler(new StreamOutput(fopen('/var/log/myapp/app.log', 'a'), decorated: false)))
        ->setFormatter(new LineFormatter()),
    $errors,
]), showTimestamps: true);
```

Because each handler gets its own clone, formatters on different branches do not affect each other.

## PhpErrorLogHandler

Writes each item with `error_log()`. Where that ends up depends on the `error_log` ini setting.

```php
use Hobosoft\Library\Logger\Handlers\PhpErrorLogHandler;

new PhpErrorLogHandler(
    int $messageType = PhpErrorLogHandler::OPERATING_SYSTEM,
    bool $expandNewlines = false,
);
```

| Option | Meaning |
|--------|---------|
| `messageType` | `OPERATING_SYSTEM` (0) uses PHP's error log; `SAPI` (4) sends to the SAPI logger, for example the web server log. Anything else throws `InvalidArgumentException`. |
| `expandNewlines` | Write each line of a multi-line record as a separate entry. |

Its default formatter is a `LineFormatter` with the format
`%channel%.%level_name%: %message% %context%`, because `error_log()` adds its own timestamp.
Trailing newlines are stripped.

```php
$logger = new Logger(new PhpErrorLogHandler());
$logger->getChannel('app')->error('Boom');
// [18-Oct-2026 19:47:24 UTC] app.ERROR: Boom
```

To send records somewhere `hobosoft/output` does not already cover, implement `OutputInterface`
and pass it to an `OutputHandler`. See [Extending the library](extending.md#output).
