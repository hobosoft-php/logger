# Processors

A processor receives a `LogItem` and returns it, usually with extra data added to its `context`.
Processors implement `Hobosoft\Library\Logger\Contracts\Handlers\ProcessorInterface`:

```php
interface ProcessorInterface
{
    public function process(LogItem $item): LogItem;
    public function processBatch(array $items): array;
}
```

Extend `Hobosoft\Library\Logger\Processors\AbstractProcessor` and you only need to write `process()`.

## Where processors run

| Holder                                                          | Processors run…                                     |
|-----------------------------------------------------------------|-----------------------------------------------------|
| [`ProcessorHandler`](handlers.md#processorhandler)     | on every item passing through that cascade step. Put one in front of a single branch of a [`GroupHandler`](output.md#grouphandler) to enrich only that branch. |
| [`Channel`](logger-and-channels.md#channel-processors) | on that channel's items only.                       |

Both use the same stack API:

```php
$holder->pushProcessor(new HostnameProcessor());            // one processor
$holder->pushProcessor([new TagProcessor(['a']), $other]);  // several
$holder->pushProcessor(fn() => new HostnameProcessor());    // a lazy factory
$holder->popProcessor();                                     // remove the most recently pushed
```

**Order:** processors run most-recently-pushed first. When you pass an array, the items are pushed
in array order, so the last one runs first. `popProcessor()` on an empty stack throws
`LogicException`.

## Built-in processors

### ChannelProcessor

Sets `context['channel']`, overwriting any existing value. Every `Channel` uses one internally; you
can also use it to label a whole cascade.

```php
use Hobosoft\Library\Logger\Processors\ChannelProcessor;

new ChannelProcessor('worker');
// context: ['channel' => 'worker']
```

### HostnameProcessor

Sets `context['hostname']` to `gethostname()`. The value is looked up once and cached.

```php
use Hobosoft\Library\Logger\Processors\HostnameProcessor;

new HostnameProcessor();
// context: ['hostname' => 'web-01']
```

### TagProcessor

Sets `context['tags']` to a list of tags, which [`TagFilter`](filters.md#tagfilter) can match.

```php
use Hobosoft\Library\Logger\Processors\TagProcessor;

$tags = new TagProcessor(['web']);
$tags->addTags(['checkout']);   // ['web', 'checkout']
$tags->setTags(['cli']);        // replaces: ['cli']
```

`TagProcessor` replaces any existing `tags` entry rather than merging with it.

### TimestampProcessor

Sets `context['timestamp']` to the current time. [`LineFormatter`](formatters.md#lineformatter)
moves it into the `%timestamp%` placeholder.

```php
use Hobosoft\Library\Logger\Processors\TimestampProcessor;

new TimestampProcessor();                       // '2026-10-18 19:47:10' (Y-m-d H:i:s)
new TimestampProcessor(asUnixTimestamp: true);  // 1792353430
```

`formatTimestamp()` is public, so you can use it to format other times the same way. It accepts a
`DateTimeImmutable`, a Unix timestamp or any string `DateTimeImmutable` understands:

```php
$ts = new TimestampProcessor();
$ts->formatTimestamp('2026-10-18 01:02:03.456');  // '2026-10-18 01:02:03'
$ts->formatTimestamp(1700000000);                 // '2023-11-14 22:13:20' (in the default time zone)
```

`new Logger(showTimestamps: true)` adds a `TimestampProcessor` for you.

## Example: enriching every record

```php
use Hobosoft\Library\Logger\Formatters\LineFormatter;
use Hobosoft\Library\Logger\Handlers\ProcessorHandler;
use Hobosoft\Library\Logger\Logger;
use Hobosoft\Library\Logger\Processors\HostnameProcessor;
use Hobosoft\Library\Logger\Processors\TagProcessor;
use Hobosoft\Library\Output\StreamOutput;
use Hobosoft\Library\Logger\Handlers\OutputHandler;
use Hobosoft\Library\Logger\Processors\TimestampProcessor;

$enrich = new ProcessorHandler('enrich', [
    new HostnameProcessor(),
    new TagProcessor(['api']),
    new TimestampProcessor(),
]);
$enrich->setOutputDestination(
    (new OutputHandler(new StreamOutput(STDOUT, decorated: false)))->setFormatter(new LineFormatter())
);

$logger = new Logger($enrich);
$logger->info('Request handled', ['status' => 200]);
```

```text
[2026-10-18 19:47:10] INFO: default: Request handled {"status":200,"tags":["api"],"hostname":"web-01"}
```

To write your own, see [Extending the library](extending.md#processors).
