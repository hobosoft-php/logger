# Writers

Writers deliver items somewhere: the screen, a file, the PHP error log, memory, or other writers.
They implement `Hobosoft\Logger\Contracts\Handlers\WriterInterface`, which combines
`HandlerInterface`, `ClosableInterface` and `FormattableInterface`.

All built-in writers extend `Hobosoft\Logger\Writers\AbstractWriter`, which gives every writer:

- A formatter: `setFormatter(FormatterInterface|Closure $formatter): self` and `getFormatter()`.
  The default is `PassthruFormatter` (see [formatters](formatters.md)).
- An optional output destination and name, like [handlers](handlers.md). Only `BufferWriter`
  actually sends items to its destination.
- `flush()`, `close()` and `reset()`. Unless a writer overrides them, they pass the call on to the
  output destination.

| Writer                                        | Sends items to…                                  |
|-----------------------------------------------|--------------------------------------------------|
| [`PrintWriter`](#printwriter)                 | PHP's output buffer (`print`)                    |
| [`StdoutWriter`](#stdoutwriter)               | `php://stdout`                                   |
| [`StreamWriter`](#streamwriter)               | Any stream resource or URL                       |
| [`FileWriter`](#filewriter)                   | A file (appending)                               |
| [`PhpErrorLogWriter`](#phperrorlogwriter)     | `error_log()`                                    |
| [`BufferWriter`](#bufferwriter)               | Memory, then its output destination in batches   |
| [`GroupWriter`](#groupwriter)                 | Several writers                                  |
| [`NullWriter`](#nullwriter)                   | Nowhere                                          |
| [`FilterWriterWrapper`](#filterwriterwrapper) | A wrapped writer, if a filter accepts the item   |
| [`ProcessorWriterWrapper`](#processorwriterwrapper) | A wrapped writer, after processing the item |

## PrintWriter

Prints each formatted item with `print`. It goes through PHP's output buffering, so `ob_start()`
captures it. That makes it a good choice for web responses and tests. It is the default writer of
`new Logger()`.

```php
use Hobosoft\Logger\Writers\PrintWriter;

$writer = (new PrintWriter())->setFormatter(new LineFormatter());
```

## StdoutWriter

Writes to `php://stdout`, skipping output buffering. Use it for CLI tools, workers and containers.

```php
use Hobosoft\Logger\Writers\StdoutWriter;

$writer = (new StdoutWriter())->setFormatter(new LineFormatter());
```

For standard error, use `new StreamWriter('php://stderr')`.

## StreamWriter

Writes to a PHP stream.

```php
use Hobosoft\Logger\Writers\StreamWriter;

new StreamWriter(mixed $stream, ?string $name = null);
```

- **A string** (path or URL) is opened in append mode on the first write. `close()` closes it, and
  the next write opens it again.
- **A resource** is used as-is and never closed by the writer, because you own it. Once the writer
  is closed, writing to it throws `LogicException`.

```php
$stderr = (new StreamWriter('php://stderr'))->setFormatter(new LineFormatter());

$memory = fopen('php://memory', 'w+');
$writer = (new StreamWriter($memory))->setFormatter(new LineFormatter(format: "%message%\n"));
```

| Situation                                       | Exception                     |
|-------------------------------------------------|-------------------------------|
| `$stream` is neither a string nor a resource    | `InvalidArgumentException`    |
| The path cannot be opened                       | `UnexpectedValueException`    |

`flush()` calls `fflush()` on the open stream.

## FileWriter

A `StreamWriter` for files, with a required name. It appends to the file and keeps it open between
writes. The directory must already exist.

```php
use Hobosoft\Logger\Writers\FileWriter;

$writer = (new FileWriter('app-log', '/var/log/myapp/app.log'))
    ->setFormatter(new LineFormatter());

$logger = new Logger($writer, showTimestamps: true);
$logger->error('to file');
// /var/log/myapp/app.log: [2026-10-18 19:47:24] ERROR: default: to file
```

## PhpErrorLogWriter

Writes each item with `error_log()`. Where that ends up depends on the `error_log` ini setting.

```php
use Hobosoft\Logger\Writers\PhpErrorLogWriter;

new PhpErrorLogWriter(
    int $messageType = PhpErrorLogWriter::OPERATING_SYSTEM,
    bool $expandNewlines = false,
);
```

| Option           | Meaning                                                                                            |
|------------------|----------------------------------------------------------------------------------------------------|
| `messageType`    | `OPERATING_SYSTEM` (0) uses PHP's error log; `SAPI` (4) sends to the SAPI logger, e.g. the web server log. Anything else throws `InvalidArgumentException`. |
| `expandNewlines` | Write each line of a multi-line record as a separate entry.                                       |

Its default formatter is a `LineFormatter` with the format
`%channel%.%level_name%: %message% %context%`, because `error_log()` adds its own timestamp. Trailing
newlines are stripped.

```php
$logger = new Logger(new PhpErrorLogWriter());
$logger->getChannel('app')->error('Boom');
// [18-Oct-2026 19:47:24 UTC] app.ERROR: Boom
```

## BufferWriter

Collects formatted items in memory and passes them to its output destination as one batch (with
`handleBatch()`) when:

- `flush()` is called, including through `$logger->flush()`;
- it holds `maxLines` items (default 1000);
- `close()` or `reset()` is called, including when the logger is destroyed.

```php
use Hobosoft\Logger\Writers\BufferWriter;

new BufferWriter(string $name, int $maxLines = 1000);
```

```php
$buffer = new BufferWriter('buffer', maxLines: 100);
$buffer->setOutputDestination((new PrintWriter())->setFormatter(new LineFormatter()));

$logger = new Logger($buffer);
$logger->info('one');
$logger->info('two');   // nothing printed yet

$logger->flush();
// [0] INFO: default: one
// [0] INFO: default: two
```

Without an output destination, a `BufferWriter` works as an in-memory log that keeps the most
recent `maxLines` items:

```php
$recent = new BufferWriter('recent', maxLines: 50);
$logger = new Logger($recent);

// ... later, e.g. on an error page
foreach ($recent->getItems() as $item) {
    echo $item->message, "\n";
}
$recent->clear();
```

| Method       | Description                                |
|--------------|--------------------------------------------|
| `getItems()` | The buffered `LogItem`s, oldest first.     |
| `clear()`    | Discards the buffer without sending it.    |

The buffer formats items with its own formatter as they arrive, so you can let the buffer format
and leave the destination with its passthru default, or the other way around.

## GroupWriter

Sends a clone of every item to each writer in a list. `handle()` returns `true` if at least one of
them handled the item. `flush()`, `close()` and `reset()` reach every writer that supports them.

```php
use Hobosoft\Logger\Writers\GroupWriter;

new GroupWriter(array $writers = []);
```

```php
$logger = new Logger(new GroupWriter([
    (new StdoutWriter())->setFormatter(new LineFormatter()),
    (new FileWriter('file', '/var/log/myapp/app.log'))->setFormatter(new LineFormatter()),
]));
```

Because each writer gets its own clone, writers with different formatters do not affect each other.

## NullWriter

Accepts and discards everything. Handlers without a destination use a shared `NullWriter`
(`CascadeBuilder::getNullWriter()`). Use one yourself to silence a logger, for example in tests:

```php
use Hobosoft\Logger\Writers\NullWriter;

$logger = new Logger(new NullWriter());
```

## Wrappers

`Hobosoft\Logger\Writers\WriterWrapper` is an abstract decorator. It passes `handle()`,
`handleBatch()`, `setFormatter()`, `getFormatter()`, `flush()`, `close()` and `reset()` straight to
the wrapped writer, so a wrapper can stand in wherever the writer itself would. `getWrappedWriter()`
returns the wrapped writer.

### FilterWriterWrapper

Passes items to the wrapped writer only if the [filter](filters.md) accepts them. Rejected items make
`handle()` return `false`, and batches are filtered too.

```php
use Hobosoft\Logger\Writers\FilterWriterWrapper;

new FilterWriterWrapper(WriterInterface $writer, FilterInterface|Closure $filter);
```

```php
$errorsToStderr = new FilterWriterWrapper(
    (new StreamWriter('php://stderr'))->setFormatter(new LineFormatter()),
    new LevelFilter(LogLevel::Error),
);
```

If the filter is a `Closure` that returns something other than a filter, the first write throws
`RuntimeException`.

### ProcessorWriterWrapper

Runs items, and batches, through [processors](processors.md) before passing them to the wrapped
writer. It supports `pushProcessor()` and `popProcessor()`.

```php
use Hobosoft\Logger\Writers\ProcessorWriterWrapper;

new ProcessorWriterWrapper(WriterInterface $writer, ProcessorInterface|Closure|array $processors = []);
```

```php
// Only the file gets the hostname; stdout stays short
$logger = new Logger(new GroupWriter([
    (new StdoutWriter())->setFormatter(new LineFormatter()),
    new ProcessorWriterWrapper(
        (new FileWriter('file', '/var/log/myapp/app.log'))->setFormatter(new LineFormatter()),
        new HostnameProcessor(),
    ),
]));
```

To write your own writer, see [Extending the library](extending.md#writers).
