# Filters

A filter decides whether an item continues. Filters implement
`Hobosoft\Library\Logger\Contracts\Handlers\FilterInterface`:

```php
interface FilterInterface
{
    public function accept(LogItem $item): bool;
}
```

## Where filters are used

| Holder                                                      | Effect                                                                 |
|-------------------------------------------------------------|------------------------------------------------------------------------|
| [`FilterHandler`](handlers.md#filterhandler) | Gates the next step. The item continues only if **every** filter accepts it. Inside a [`GroupHandler`](output.md#grouphandler), one branch can keep a stricter filter than the others. |

A `FilterHandler` accepts a filter instance, a list of them, or a lazy `Closure` factory.

## Built-in filters

### LevelFilter

Accepts items whose level is between a minimum and a maximum, inclusive. The defaults are `Debug`
and `Emergency`, so with no arguments it accepts everything.

```php
use Hobosoft\Library\Logger\Contracts\LogLevel;
use Hobosoft\Library\Logger\Filters\LevelFilter;

new LevelFilter(LogLevel::Warning);                     // Warning and above
new LevelFilter(maxLevel: LogLevel::Info);              // Debug and Info only
new LevelFilter(LogLevel::Notice, LogLevel::Error);     // Notice, Warning, Error
new LevelFilter('warning', 400);                        // names and integers work too
```

### ChannelFilter

Accepts items from the listed channels. Items without a `channel` context entry count as the
`default` channel.

```php
use Hobosoft\Library\Logger\Filters\ChannelFilter;

new ChannelFilter('db');                                 // only the db channel
new ChannelFilter(['db', 'cache']);                      // either channel
new ChannelFilter('default');                            // records logged directly on the Logger
new ChannelFilter(['http'], excludeChannelsInArray: true); // everything except http
```

### TagFilter

Matches the `context['tags']` list set by [`TagProcessor`](processors.md#tagprocessor). Items
without tags are treated as having none.

| Mode                           | Accepts an item when…                       |
|--------------------------------|---------------------------------------------|
| `TagFilter::MODE_INCLUDE_TAGS` | it has **at least one** of the tags (default). |
| `TagFilter::MODE_EXCLUDE_TAGS` | it is **missing at least one** of the tags. |

```php
use Hobosoft\Library\Logger\Filters\TagFilter;

new TagFilter(['sql', 'cache']);                         // tagged sql or cache
new TagFilter('audit', TagFilter::MODE_EXCLUDE_TAGS);    // not tagged audit
```

With several tags, `MODE_EXCLUDE_TAGS` accepts an item that lacks *any one* of them. To reject items
that carry *any* of several tags, use one `TagFilter` per tag in a `FilterHandler`, since all filters
there must accept.

### NoFilter

Accepts everything. It is useful as a placeholder where a filter is required.

```php
use Hobosoft\Library\Logger\Filters\NoFilter;

new NoFilter();
```

## Example: combining filters

A `FilterHandler` with several filters accepts only items that pass all of them. This one keeps
warnings and errors from the `db` channel:

```php
use Hobosoft\Library\Logger\Contracts\LogLevel;
use Hobosoft\Library\Logger\Filters\ChannelFilter;
use Hobosoft\Library\Logger\Filters\LevelFilter;
use Hobosoft\Library\Logger\Formatters\LineFormatter;
use Hobosoft\Library\Logger\Handlers\FilterHandler;
use Hobosoft\Library\Output\StreamOutput;
use Hobosoft\Library\Logger\Handlers\OutputHandler;
use Hobosoft\Library\Logger\Logger;

$filter = new FilterHandler('db-problems', [
    new ChannelFilter('db'),
    new LevelFilter(LogLevel::Warning, LogLevel::Error),
]);
$filter->setOutputDestination(
    (new OutputHandler(new StreamOutput(STDOUT, decorated: false)))->setFormatter(new LineFormatter())
);

$logger = new Logger($filter);
$db = $logger->createChannel('db');

$db->info('Connected');              // dropped: below Warning
$db->warning('Slow query');          // written
$logger->error('Not from db');       // dropped: default channel
```

For "either/or" routing, send items to several handlers with a `GroupHandler`, and put a
`FilterHandler` on each branch; see [Recipes](recipes.md#route-by-channel).

To write your own, see [Extending the library](extending.md#filters).
