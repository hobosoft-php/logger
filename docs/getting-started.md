# Getting started

## Installation

The library needs PHP 8.4 or newer, and [`hobosoft/output`](https://github.com/hobosoft/output).

```bash
composer require hobosoft/logger
```

All classes live in the `Hobosoft\Library\Logger` namespace and are loaded by Composer's autoloader.

## Your first log message

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use Hobosoft\Library\Logger\Logger;

$logger = new Logger();

$logger->info('Hello, world!');
$logger->warning('Disk space low', ['free_mb' => 120]);
```

```text
[0] INFO: default: Hello, world!
[0] WARNING: default: Disk space low {"free_mb":120}
```

With no arguments, `Logger` prints each record using a [`LineFormatter`](formatters.md#lineformatter).
Each line contains these parts:

| Part              | Meaning                                                                                    |
|-------------------|--------------------------------------------------------------------------------------------|
| `[0]`             | The record's timestamp. It is `0` because no timestamp was added (see below).              |
| `INFO`            | The level name.                                                                            |
| `default`         | The channel. Records logged directly on the logger belong to the `default` channel.        |
| `Hello, world!`   | The message.                                                                               |
| `{"free_mb":120}` | Any context left over, JSON-encoded. Empty context is omitted.                             |

## Adding timestamps

Pass `showTimestamps: true` to add a `TimestampProcessor` to the cascade:

```php
$logger = new Logger(showTimestamps: true);
$logger->notice('Deploy finished');
```

```text
[2026-10-18 19:47:10] NOTICE: default: Deploy finished
```

## Using channels

Channels let different parts of an application log under their own name:

```php
$db = $logger->createChannel('db');
$db->error('Query failed', ['sql' => 'SELECT 1']);
```

```text
[2026-10-18 19:47:10] ERROR: db: Query failed {"sql":"SELECT 1"}
```

See [Logger and channels](logger-and-channels.md) for more.

## Choosing where records go

Pass a handler, or any `OutputInterface`, to the constructor. This example appends to a file.
You open the stream, and you close it:

```php
use Hobosoft\Library\Output\StreamOutput;
use Hobosoft\Library\Logger\Formatters\LineFormatter;
use Hobosoft\Library\Logger\Handlers\OutputHandler;
use Hobosoft\Library\Logger\Logger;

$log = fopen('/var/log/myapp/app.log', 'a');
$handler = (new OutputHandler(new StreamOutput($log, decorated: false)))
    ->setFormatter(new LineFormatter());

$logger = new Logger($handler, showTimestamps: true);
$logger->error('Something broke');
```

> An `OutputHandler` uses a `PassthruFormatter` unless you give it another formatter. A
> passthru-formatted record is written as `LEVEL:  message` with no newline, so you will almost
> always want to call `setFormatter()` on handlers that produce text. Passing an `OutputInterface`
> straight to `new Logger()` installs a `LineFormatter` for you.

## Next steps

- Learn how records flow in [Core concepts](concepts.md).
- Browse [output](output.md), [processors](processors.md) and [filters](filters.md).
- Copy a complete setup from [Recipes](recipes.md).
