# Hobosoft Logger

A small, composable [PSR-3](https://www.php-fig.org/psr/psr-3/) logging library for PHP 8.4+.

Log records travel through a **cascade**: a chain of handlers that process, filter and format each
record before an [output](docs/output.md) sends it somewhere. You can split the cascade into
**channels** for different parts of your application.

```php
use Hobosoft\Library\Logger\Logger;

$logger = new Logger();

$logger->info('Hello, world!');
$logger->warning('Disk space low', ['free_mb' => 120]);
$logger->createChannel('db')->error('Query failed', ['sql' => 'SELECT 1']);
```

```text
[0] INFO: default: Hello, world!
[0] WARNING: default: Disk space low {"free_mb":120}
[0] ERROR: db: Query failed {"sql":"SELECT 1"}
```

## Features

- A PSR-3 `LoggerInterface`, so it works anywhere a PSR logger is accepted.
- Named channels that tag every record and can carry their own processors.
- Processors that enrich records: timestamps, hostname, channel, tags, or your own.
- Filters by level range, channel or tag, usable as cascade steps or on one branch of a group.
- Formatters: a configurable `LineFormatter` (with JSON-encoded context and exception
  normalization), plus passthru and newline formatters.
- Delivery through [`hobosoft/output`](https://github.com/hobosoft/output): stdout, the output
  buffer, files, any PHP stream, null, or the same text to several outputs. `error_log()`,
  in-memory record buffers and per-branch fan-out stay in this library.
- `flush()`, `close()` and `reset()` propagate through the whole cascade.

## Requirements

- PHP 8.4 or newer
- [`psr/log`](https://github.com/php-fig/log) 3.x
- [`hobosoft/output`](https://github.com/hobosoft/output)

## Installation

```bash
composer require hobosoft/logger
```

## Quick start

Send everything to a file with timestamps, and print only errors to stdout:

```php
use Hobosoft\Library\Output\StreamOutput;
use Hobosoft\Library\Logger\Contracts\LogLevel;
use Hobosoft\Library\Logger\Filters\LevelFilter;
use Hobosoft\Library\Logger\Formatters\LineFormatter;
use Hobosoft\Library\Logger\Handlers\FilterHandler;
use Hobosoft\Library\Logger\Handlers\GroupHandler;
use Hobosoft\Library\Logger\Handlers\OutputHandler;
use Hobosoft\Library\Logger\Logger;

$stdout = (new OutputHandler(new StreamOutput(STDOUT, decorated: false)))
    ->setFormatter(new LineFormatter());
$errors = new FilterHandler('errors', new LevelFilter(LogLevel::Error));
$errors->setOutputDestination($stdout);

$logger = new Logger(
    new GroupHandler([
        (new OutputHandler(new StreamOutput(fopen(__DIR__ . '/var/log/app.log', 'a'), decorated: false)))
            ->setFormatter(new LineFormatter()),
        $errors,
    ]),
    showTimestamps: true,
);

// The var/log directory must already exist. You open the file, and you close it.
$logger->info('Application started');             // file only
$logger->error('Payment failed', ['order' => 7]);  // file and stdout
```

## Documentation

Full documentation with examples is in [`docs/`](docs/README.md):

- [Getting started](docs/getting-started.md)
- [Core concepts](docs/concepts.md): log items, levels and the cascade
- [Logger and channels](docs/logger-and-channels.md)
- [Processors](docs/processors.md)
- [Filters](docs/filters.md)
- [Formatters](docs/formatters.md)
- [Handlers](docs/handlers.md)
- [Output](docs/output.md)
- [Cascade builder](docs/cascade-builder.md)
- [Extending the library](docs/extending.md)
- [Recipes](docs/recipes.md)

See [CHANGELOG.md](CHANGELOG.md) for release notes.

## Testing

```bash
composer install
./vendor/bin/pest
```

## License

MIT, as declared in `composer.json`.
