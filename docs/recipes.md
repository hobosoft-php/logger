# Recipes

Complete setups for common situations. Each one assumes Composer's autoloader is loaded.

## CLI tool: readable output on stdout

```php
use Hobosoft\Logger\Formatters\LineFormatter;
use Hobosoft\Logger\Logger;
use Hobosoft\Logger\Writers\StdoutWriter;

$logger = new Logger(
    (new StdoutWriter())->setFormatter(new LineFormatter(format: "%level_name% %message% %context%\n")),
);

$logger->info('Importing', ['file' => 'users.csv']);
// INFO Importing {"file":"users.csv"}
```

## Application log file plus errors on stderr

```php
use Hobosoft\Logger\Contracts\LogLevel;
use Hobosoft\Logger\Filters\LevelFilter;
use Hobosoft\Logger\Formatters\LineFormatter;
use Hobosoft\Logger\Logger;
use Hobosoft\Logger\Writers\FileWriter;
use Hobosoft\Logger\Writers\FilterWriterWrapper;
use Hobosoft\Logger\Writers\GroupWriter;
use Hobosoft\Logger\Writers\StreamWriter;

$logger = new Logger(
    new GroupWriter([
        (new FileWriter('app', '/var/log/myapp/app.log'))->setFormatter(new LineFormatter()),
        new FilterWriterWrapper(
            (new StreamWriter('php://stderr'))->setFormatter(new LineFormatter()),
            new LevelFilter(LogLevel::Error),
        ),
    ]),
    showTimestamps: true,
);
```

## Route by channel

Give each channel its own file and keep a combined log as well:

```php
use Hobosoft\Logger\Filters\ChannelFilter;
use Hobosoft\Logger\Filters\NoFilter;
use Hobosoft\Logger\Formatters\LineFormatter;
use Hobosoft\Logger\Logger;
use Hobosoft\Logger\Writers\FileWriter;
use Hobosoft\Logger\Writers\FilterWriterWrapper;
use Hobosoft\Logger\Writers\GroupWriter;

$file = fn(string $name) => (new FileWriter($name, "/var/log/myapp/{$name}.log"))
    ->setFormatter(new LineFormatter());

$logger = new Logger(
    new GroupWriter([
        new FilterWriterWrapper($file('all'), new NoFilter()),
        new FilterWriterWrapper($file('db'), new ChannelFilter('db')),
        new FilterWriterWrapper($file('http'), new ChannelFilter('http')),
        new FilterWriterWrapper($file('other'), new ChannelFilter(['db', 'http'], excludeChannelsInArray: true)),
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
use Hobosoft\Logger\Formatters\LineFormatter;
use Hobosoft\Logger\Logger;
use Hobosoft\Logger\Writers\BufferWriter;
use Hobosoft\Logger\Writers\FileWriter;

$buffer = new BufferWriter('request', maxLines: 500);
$buffer->setOutputDestination(
    (new FileWriter('app', '/var/log/myapp/app.log'))->setFormatter(new LineFormatter())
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

A `BufferWriter` without a destination keeps the most recent records in memory:

```php
use Hobosoft\Logger\Formatters\LineFormatter;
use Hobosoft\Logger\Logger;
use Hobosoft\Logger\Writers\BufferWriter;
use Hobosoft\Logger\Writers\FileWriter;
use Hobosoft\Logger\Writers\GroupWriter;

$recent = (new BufferWriter('recent', maxLines: 20))->setFormatter(new LineFormatter());

$logger = new Logger(new GroupWriter([
    (new FileWriter('app', '/var/log/myapp/app.log'))->setFormatter(new LineFormatter()),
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
$logger = new Logger(
    new ProcessorHandler('enrich', [new HostnameProcessor(), new TimestampProcessor(asUnixTimestamp: true)]),
);
$logger->getWriter()->setOutputDestination(
    (new StdoutWriter())->setFormatter(new JsonLinesFormatter())
);

$logger->info('Order placed', ['order' => 7]);
// {"level":200,"level_name":"INFO","message":"Order placed","context":{"order":7,"timestamp":1792353430,"hostname":"web-01"}}
```

## Silence logging in tests

```php
use Hobosoft\Logger\Logger;
use Hobosoft\Logger\Writers\NullWriter;

$service = new InvoiceService(new Logger(new NullWriter()));
```

Or capture records to assert on them, using a `BufferWriter` with no destination:

```php
$captured = new BufferWriter('test');
$service = new InvoiceService(new Logger($captured));

$service->send(42);

$messages = array_map(fn($item) => $item->message, $captured->getItems());
// ['Sending invoice']
```
