# Cascade builder

`Hobosoft\Logger\CascadeBuilder` is a handler that stands in for ("imitates") the first handler of
a cascade. It also keeps a registry of the cascade's parts by name. Use it when you want:

- a single object, the logger's writer, through which you can reach and rewire the cascade after
  the logger is created;
- to look up parts of the cascade by name, for example when building it from configuration;
- to find the end of a cascade.

## Imitation

The builder forwards `handle()` to the imitated handler. Any method the builder does not have
itself is forwarded through `__call()`.

```php
use Hobosoft\Logger\CascadeBuilder;
use Hobosoft\Logger\Handlers\ProcessorHandler;

$builder = (new CascadeBuilder())->imitate(new ProcessorHandler('start'));

// Forwarded to the ProcessorHandler
$builder->pushProcessor(new TagProcessor(['cli']));
$builder->setOutputDestination($writer);
```

`imitate()` also accepts a class name, which is instantiated with
`CascadeBuilder::IMITATE_HANDLER_NAME` (`'imitation_target'`) as its name:

```php
$builder = (new CascadeBuilder())->imitate(PassthruHandler::class);
$builder->getName();   // 'imitation_target'
```

| Method                          | Description                                                                |
|---------------------------------|----------------------------------------------------------------------------|
| `imitate($handler)`             | Sets the imitated handler (instance or class name) and returns the builder. |
| `isImitating()`                 | Whether a handler has been set.                                            |
| `getImitatedHandler()`          | The imitated handler, or `null`.                                           |
| `handle($item)`                 | Forwards to the imitated handler. Returns `false` if there is none.        |
| `flush()`, `close()`, `reset()` | Forwarded to the imitated handler if it supports them.                     |

Before `imitate()` is called, forwarded calls throw `BadMethodCallException` ("imitation has not
been enabled yet"). Calls to methods the imitated handler lacks throw `BadMethodCallException` too.

## Using it with Logger

When the `Logger` receives a `CascadeBuilder` that is not imitating anything yet, it makes it imitate
a new `ProcessorHandler`. A factory closure is the most convenient way to pass one:

```php
use Hobosoft\Logger\CascadeBuilder;
use Hobosoft\Logger\Formatters\LineFormatter;
use Hobosoft\Logger\Logger;
use Hobosoft\Logger\Processors\TagProcessor;
use Hobosoft\Logger\Writers\PrintWriter;

$logger = new Logger(fn(Logger $logger) => new CascadeBuilder());

/** @var CascadeBuilder $builder */
$builder = $logger->getWriter();
$builder->pushProcessor(new TagProcessor(['cli']));
$builder->setOutputDestination(
    $builder->add('printer', (new PrintWriter())->setFormatter(new LineFormatter()))
);

$logger->info('via builder');
// [0] INFO: default: via builder {"tags":["cli"]}
```

`showTimestamps: true` works with a builder too; the timestamp processor is pushed onto the imitated
`ProcessorHandler`.

## The registry

`add(string $name, object|string $part)` registers a cascade part under a name and returns it. A
class name is instantiated with `$name` as its only constructor argument, which suits writers and
handlers whose first parameter is a name, such as `BufferWriter` and `ProcessorHandler`.

```php
$buffer = $builder->add('buffer', BufferWriter::class);   // new BufferWriter('buffer')
$builder->add('line', new LineFormatter());
$builder->add('errors', new LevelFilter(LogLevel::Error));

$builder->get('buffer');    // the BufferWriter
$builder->get('missing');   // null
```

Each part is classified as a `processor`, `formatter`, `filter`, `writer` or `handler`. Any other
object throws `Hobosoft\Logger\Exceptions\InvalidArgumentException`.

Registering a part does **not** connect it to the cascade. Use `setOutputDestination()` for that.

## Finding the end of the cascade

`getCascadeEnd()` follows output destinations from the imitated handler and returns the last
handler, or `null` if the builder is not imitating anything. This is handy for appending a step:

```php
$builder->getCascadeEnd()->setOutputDestination(new BufferWriter('late-addition'));
```

## The shared NullWriter

`CascadeBuilder::getNullWriter()` returns the single `NullWriter` that every unconnected handler
reports as its output destination.
