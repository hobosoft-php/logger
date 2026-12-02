# Logger and channels

## The Logger

`Hobosoft\Library\Logger\Logger` implements PSR-3's `Psr\Log\LoggerInterface` and this library's
`Hobosoft\Library\Logger\Contracts\LoggerInterface`, which adds channel management.

```php
public function __construct(
    HandlerInterface|OutputInterface|Closure|null $writer = null,
    bool $showTimestamps = false,
)
```

### The `$writer` argument

| Value              | Result                                                                                                                          |
|--------------------|---------------------------------------------------------------------------------------------------------------------------------|
| `null` (default)   | A `ProcessorHandler` whose destination is an `OutputHandler` on `php://output`, with a `LineFormatter`.                         |
| A handler          | Used as the start of the cascade.                                                                                               |
| An `OutputInterface` | Wrapped in an `OutputHandler` with a `LineFormatter`.                                                                         |
| A `Closure`        | Called with the `Logger` instance. Must return a handler or an `OutputInterface`, otherwise `InvalidArgumentException`.        |
| A `CascadeBuilder` | If it is not already imitating a handler, it is set up to imitate a new `ProcessorHandler`. See [Cascade builder](cascade-builder.md). |

```php
use Hobosoft\Library\Output\StreamOutput;
use Hobosoft\Library\Logger\Formatters\LineFormatter;
use Hobosoft\Library\Logger\Handlers\OutputHandler;
use Hobosoft\Library\Logger\Logger;

// Default: write to the output buffer
$logger = new Logger();

// Standard output. Passing the output installs a LineFormatter.
$logger = new Logger(new StreamOutput(STDOUT, decorated: false));

// Choose the formatter yourself
$logger = new Logger(
    (new OutputHandler(new StreamOutput(STDOUT, decorated: false)))->setFormatter(new LineFormatter())
);

// A factory, handy when the cascade needs the logger itself
$logger = new Logger(fn(Logger $logger) => new StreamOutput(STDOUT, decorated: false));
```

### The `$showTimestamps` argument

When `true`, a [`TimestampProcessor`](processors.md#timestampprocessor) adds a `timestamp` to
every record's context:

- If the handler accepts processors (`ProcessorHandler`, or a `CascadeBuilder` imitating one), the
  processor is pushed onto it.
- Otherwise the handler is wrapped in a new `ProcessorHandler`, and `getWriter()` returns that
  wrapper.

### Logging

All PSR-3 methods are available:

```php
$logger->emergency('...');
$logger->alert('...');
$logger->critical('...');
$logger->error('...');
$logger->warning('...');
$logger->notice('...');
$logger->info('...');
$logger->debug('...');

$logger->log('warning', 'By PSR-3 name');
$logger->log(400, 'By integer value');
$logger->log(LogLevel::Alert, 'By enum');
$logger->log(LogItem::create(LogLevel::Debug, 'A prepared item'));
```

Any other level type throws `Hobosoft\Library\Logger\Exceptions\InvalidArgumentException`. An unknown PSR-3
name throws `UnhandledMatchError` and an unknown integer throws `ValueError`.

> **Placeholders:** PSR-3 `{placeholder}` interpolation is not performed automatically, and the
> message is stored as given. [Extending the library](extending.md#a-psr-3-placeholder-processor)
> shows a processor that adds it.

### Other methods

| Method            | Description                                                                 |
|-------------------|-----------------------------------------------------------------------------|
| `getWriter()`     | The handler at the start of the cascade.                                    |
| `asPsrLogger()`   | Returns the logger typed as `Psr\Log\LoggerInterface`.                      |
| `flush()`         | Flushes the cascade and all channels.                                       |
| `reset()`         | Resets the cascade and all channels.                                        |
| `close()`         | Closes the cascade and all channels. Called automatically on destruction.  |

### Using it as a PSR-3 dependency

Because `Logger` is a standard PSR-3 logger, you can pass it to any library that accepts one:

```php
use Psr\Log\LoggerInterface;

final class InvoiceService
{
    public function __construct(private LoggerInterface $logger) {}

    public function send(int $id): void
    {
        $this->logger->info('Sending invoice', ['invoice' => $id]);
    }
}

new InvoiceService($logger->getChannel('billing'));
```

Channels are PSR-3 loggers too, so you can give each service its own channel.

## Channels

A channel is a named, lightweight PSR-3 logger that sends its records through its parent logger's
cascade. Every record a channel logs gets its name in `context['channel']`, which
[`LineFormatter`](formatters.md#lineformatter) shows and [`ChannelFilter`](filters.md#channelfilter)
can match on.

```php
$db = $logger->createChannel('db');
$db->warning('Slow query', ['ms' => 912]);
// [0] WARNING: db: Slow query {"ms":912}
```

### Creating and getting channels

| Method                        | Behaviour                                                                    |
|-------------------------------|------------------------------------------------------------------------------|
| `createChannel(string $name)` | Creates a channel. Throws `ChannelAlreadyCreatedException` if it exists.     |
| `getChannel(string $name)`    | Returns the existing channel, or creates it.                                 |
| `Channel::create($logger, $name)` | Shorthand for `$logger->createChannel($name)`.                           |
| `getChannelNames()`           | Names of all open channels.                                                  |
| `closeChannel(string $name)`  | Forgets a channel. Usually called through `Channel::close()`.                |

```php
use Hobosoft\Library\Logger\Exceptions\ChannelAlreadyCreatedException;

$http = $logger->getChannel('http');   // creates it
$same = $logger->getChannel('http');   // same instance

try {
    $logger->createChannel('http');
} catch (ChannelAlreadyCreatedException $e) {
    // "Logger channel 'http' has already been created."
}

$logger->getChannelNames();            // ['http']
```

Records logged on the logger itself have no `channel` context entry, so formatters and filters
treat them as the `default` channel.

### Channel processors

Channels accept processors, which run only on that channel's records, before the logger's cascade:

```php
use Hobosoft\Library\Logger\Processors\TagProcessor;

$db = $logger->createChannel('db');
$db->pushProcessor(new TagProcessor(['sql']));

$db->info('Connected');
// context: ['tags' => ['sql'], 'channel' => 'db']
```

`popProcessor()` removes and returns the most recently pushed processor.

### Closing channels

```php
$db->close();
$db->isClosed();                 // true
$logger->getChannelNames();      // 'db' is gone

$db->info('Too late');
// The logger receives a NOTICE instead: "Channel:  log channel 'db' is closed."
```

`$logger->close()` closes every channel. After that, `getChannel('db')` creates a fresh channel,
but any old `Channel` objects you kept stay closed.
