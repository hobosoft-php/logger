# Recipes

Complete setups for common situations. Each one assumes Composer's autoloader is loaded. You open
every stream, and you close it. Directories for log files must already exist.

## CLI tool: readable output on stdout

```php
use Hobosoft\Library\Output\StreamOutput;
use Hobosoft\Library\Logger\Formatters\LineFormatter;
use Hobosoft\Library\Logger\Handlers\OutputHandler;
use Hobosoft\Library\Logger\Logger;

$logger = new Logger(
    (new OutputHandler(new StreamOutput(STDOUT, decorated: false)))
        ->setFormatter(new LineFormatter(format: "%level_name% %message% %context%\n")),
);

$logger->info('Importing', ['file' => 'users.csv']);
// INFO Importing {"file":"users.csv"}
```

## Application log file plus errors on stderr

```php
use Hobosoft\Library\Output\StreamOutput;
use Hobosoft\Library\Logger\Contracts\LogLevel;
use Hobosoft\Library\Logger\Filters\LevelFilter;
use Hobosoft\Library\Logger\Formatters\LineFormatter;
use Hobosoft\Library\Logger\Handlers\FilterHandler;
use Hobosoft\Library\Logger\Handlers\GroupHandler;
use Hobosoft\Library\Logger\Handlers\OutputHandler;
use Hobosoft\Library\Logger\Logger;

$log = fopen('/var/log/myapp/app.log', 'a');
$errors = new FilterHandler('errors', new LevelFilter(LogLevel::Error));
$errors->setOutputDestination(
    (new OutputHandler(new StreamOutput(STDERR, decorated: false)))->setFormatter(new LineFormatter())
);

$logger = new Logger(
    new GroupHandler([
        (new OutputHandler(new StreamOutput($log, decorated: false)))->setFormatter(new LineFormatter()),
        $errors,
    ]),
    showTimestamps: true,
);
```

When every destination should receive the same formatted line, one `OutputHandler` around a
`CombinedOutput` is enough. The group above exists because stderr only receives errors.

## Route by channel

Give each channel its own file and keep a combined log as well:

```php
use Hobosoft\Library\Output\StreamOutput;
use Hobosoft\Library\Logger\Contracts\Handlers\FilterInterface;
use Hobosoft\Library\Logger\Filters\ChannelFilter;
use Hobosoft\Library\Logger\Filters\NoFilter;
use Hobosoft\Library\Logger\Formatters\LineFormatter;
use Hobosoft\Library\Logger\Handlers\FilterHandler;
use Hobosoft\Library\Logger\Handlers\GroupHandler;
use Hobosoft\Library\Logger\Handlers\OutputHandler;
use Hobosoft\Library\Logger\Logger;

$branch = function (string $name, FilterInterface $filter): FilterHandler {
    $stream = fopen("/var/log/myapp/{$name}.log", 'a');
    $output = (new OutputHandler(new StreamOutput($stream, decorated: false)))
        ->setFormatter(new LineFormatter());
    $handler = new FilterHandler($name, $filter);
    $handler->setOutputDestination($output);
    return $handler;
};

$logger = new Logger(
    new GroupHandler([
        $branch('all', new NoFilter()),
        $branch('db', new ChannelFilter('db')),
        $branch('http', new ChannelFilter('http')),
        $branch('other', new ChannelFilter(['db', 'http'], excludeChannelsInArray: true)),
    ]),
    showTimestamps: true,
);

$logger->getChannel('db')->info('Connected');   // all.log and db.log
$logger->info('Booted');                        // all.log and other.log
```

## Web request: buffer, then write once

Collect a request's records in memory and write them together, either at the end of the request or
when the logger is destroyed:

```php
use Hobosoft\Library\Output\StreamOutput;
use Hobosoft\Library\Logger\Formatters\LineFormatter;
use Hobosoft\Library\Logger\Handlers\BufferHandler;
use Hobosoft\Library\Logger\Handlers\OutputHandler;
use Hobosoft\Library\Logger\Logger;

$log = fopen('/var/log/myapp/app.log', 'a');
$buffer = new BufferHandler('request', maxLines: 500);
$buffer->setOutputDestination(
    (new OutputHandler(new StreamOutput($log, decorated: false)))->setFormatter(new LineFormatter())
);

$logger = new Logger($buffer, showTimestamps: true);

// ... handle the request ...

$logger->flush();   // optional: the logger also flushes when it is destroyed
```

## Long-running worker

Reset between jobs, so buffers are written and processors with per-job state start fresh:

```php
$logger = new Logger($cascade, showTimestamps: true);

while ($job = $queue->next()) {
    $channel = $logger->getChannel('worker');
    $channel->info('Job started', ['id' => $job->id]);

    $job->run();

    $logger->reset();
}

$logger->close();
```

## Show recent records on an error page

A `BufferHandler` without a destination keeps the most recent records in memory:

```php
use Hobosoft\Library\Output\StreamOutput;
use Hobosoft\Library\Logger\Formatters\LineFormatter;
use Hobosoft\Library\Logger\Handlers\BufferHandler;
use Hobosoft\Library\Logger\Handlers\GroupHandler;
use Hobosoft\Library\Logger\Handlers\OutputHandler;
use Hobosoft\Library\Logger\Logger;

$log = fopen('/var/log/myapp/app.log', 'a');
$recent = (new BufferHandler('recent', maxLines: 20))->setFormatter(new LineFormatter());

$logger = new Logger(new GroupHandler([
    (new OutputHandler(new StreamOutput($log, decorated: false)))->setFormatter(new LineFormatter()),
    $recent,
]), showTimestamps: true);

set_exception_handler(function (Throwable $e) use ($logger, $recent) {
    $logger->critical('Unhandled exception', ['exception' => $e]);
    echo '<pre>';
    foreach ($recent->getItems() as $item) {
        echo htmlspecialchars((string) $item);
    }
    echo '</pre>';
});
```

## Structured JSON logs for a log collector

Using the `JsonLinesFormatter` from [Extending the library](extending.md#formatters):

```php
use Hobosoft\Library\Output\StreamOutput;
use Hobosoft\Library\Logger\Handlers\OutputHandler;

$logger = new Logger(
    new ProcessorHandler('enrich', [new HostnameProcessor(), new TimestampProcessor(asUnixTimestamp: true)]),
);
$logger->getWriter()->setOutputDestination(
    (new OutputHandler(new StreamOutput(STDOUT, decorated: false)))->setFormatter(new JsonLinesFormatter())
);

$logger->info('Order placed', ['order' => 7]);
// {"level":200,"level_name":"INFO","message":"Order placed","context":{"order":7,"timestamp":1792353430,"hostname":"web-01"}}
```

## Silence logging in tests

```php
use Hobosoft\Library\Output\NullOutput;
use Hobosoft\Library\Logger\Logger;

$service = new InvoiceService(new Logger(new NullOutput()));
```

Or capture records to assert on them, using a `BufferHandler` with no destination:

```php
use Hobosoft\Library\Logger\Handlers\BufferHandler;

$captured = new BufferHandler('test');
$service = new InvoiceService(new Logger($captured));

$service->send(42);

$messages = array_map(fn($item) => $item->message, $captured->getItems());
// ['Sending invoice']
```
