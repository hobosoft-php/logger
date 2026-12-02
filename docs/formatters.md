# Formatters

A formatter renders an item into text by setting `$item->formatted`, then returns the item.
Formatters implement `Hobosoft\Library\Logger\Contracts\Handlers\FormatterInterface`:

```php
interface FormatterInterface
{
    public function format(LogItem $item): LogItem;
    public function formatBatch(array $items): array;
}
```

Extend `Hobosoft\Library\Logger\Formatters\AbstractFormatter` and you only need to write `format()`.

## Where formatters are used

- **`OutputHandler`**, **`BufferHandler`** and **`PhpErrorLogHandler`** each have a formatter, set
  with `setFormatter()` and read with `getFormatter()`. The default is `PassthruFormatter`.
  `PhpErrorLogHandler` is the exception and defaults to a `LineFormatter`.
- **[`FormatterHandler`](handlers.md#formatterhandler)** formats items as a cascade step, before
  they reach later handlers.

`setFormatter()` returns the handler, so you can create and configure one in one expression.
It also accepts a lazy `Closure`:

```php
use Hobosoft\Library\Output\StreamOutput;
use Hobosoft\Library\Logger\Handlers\OutputHandler;

$handler = (new OutputHandler(new StreamOutput(STDOUT, decorated: false)))->setFormatter(new LineFormatter());
$handler = (new OutputHandler(new StreamOutput(STDOUT, decorated: false)))->setFormatter(fn() => new LineFormatter());
```

## LineFormatter

`Hobosoft\Library\Logger\Formatters\LineFormatter` renders each item as a single line from a template.

```php
public function __construct(
    int $maxLevelNameLength = 10,
    bool $allowInlineLineBreaks = true,
    bool $ignoreEmptyContext = true,
    ?string $format = null,
)
```

The default template is `LineFormatter::SIMPLE_FORMAT`:

```text
[%timestamp%] %level_name%: %channel%: %message% %context%\n
```

### Placeholders

| Placeholder        | Value                                                                                         |
|--------------------|-----------------------------------------------------------------------------------------------|
| `%message%`        | The message.                                                                                  |
| `%level%`          | The numeric level, e.g. `400`.                                                                |
| `%level_name%`     | The level name, e.g. `ERROR`, cut to `maxLevelNameLength` characters.                         |
| `%channel%`        | `context['channel']`, or `default`. It is removed from the context.                           |
| `%timestamp%`      | `context['timestamp']`, or `0`. It is removed from the context.                               |
| `%context%`        | The remaining context, JSON-encoded.                                                          |
| `%context.<key>%`  | A single context value. Used keys are removed from `%context%`; missing keys become empty.    |

```php
use Hobosoft\Library\Logger\Contracts\LogLevel;
use Hobosoft\Library\Logger\Formatters\LineFormatter;
use Hobosoft\Library\Logger\LogItem;

$formatter = new LineFormatter(format: "%message% | user=%context.user% | %context%\n");
$item = LogItem::create(LogLevel::Info, 'Login', ['user' => 'ana', 'ip' => '10.0.0.1']);

echo $formatter->format($item)->formatted;
// Login | user=ana | {"ip":"10.0.0.1"}
```

Templates are used exactly as written, so include `\n` (in a double-quoted string) if you want
each record on its own line.

### Options

- **`maxLevelNameLength`**: cuts long level names, e.g. `4` turns `WARNING` into `WARN`.
- **`allowInlineLineBreaks`**: if `false`, newlines in values become spaces, so every record stays
  on one line. If `true` (the default), escaped `\n` sequences inside JSON values are turned back
  into real line breaks.
- **`ignoreEmptyContext`**: if `true` (the default), `%context%` disappears when the context is
  empty. If `false`, it renders as `[]`.

```php
new LineFormatter(maxLevelNameLength: 4, allowInlineLineBreaks: false);
```

### How values are rendered

Before rendering, the context is normalized so that it can always be encoded:

| Value                       | Rendered as                                                                 |
|-----------------------------|-----------------------------------------------------------------------------|
| `null`, `true`, `false`     | `NULL`, `true`, `false`                                                     |
| Other scalars               | As-is (`INF`/`-INF`/`NaN` for special floats)                               |
| Arrays                      | JSON. Arrays longer than 50 items and nesting deeper than 5 levels are cut off with a note. |
| `DateTimeInterface`         | `Y-m-d H:i:s.v`                                                             |
| `Throwable`                 | `class`, `message`, `code`, `file:line`, `trace`, and `previous` (recursively) |
| `JsonSerializable`          | `{"ClassName": <jsonSerialize() result>}`                                   |
| Objects with `__toString()` | `{"ClassName": "<string>"}`                                                 |
| Other objects               | `{"ClassName": <public properties>}`                                        |
| Resources                   | `[resource(<type>)]`                                                        |

```php
$logger->error('Payment failed', ['exception' => new RuntimeException('Card declined', 402)]);
// ... Payment failed {"exception":{"class":"RuntimeException","message":"Card declined","code":402,"file":"/app/src/Pay.php:31","trace":[...]}}
```

`stringify(mixed $value): string` is public if you want to render a value the same way elsewhere.

## PassthruFormatter

Leaves the item untouched. It is the default formatter for `OutputHandler` and `BufferHandler`. An
item that was never formatted is written as its `LEVEL:  message` string, with no newline. An
`OutputHandler` placed after a `FormatterHandler` keeps the passthru default, so it writes what the
handler produced.

```php
use Hobosoft\Library\Logger\Formatters\PassthruFormatter;

new PassthruFormatter();
```

## NewlineInsertingFormatter

Writes the item's current string form followed by a newline: either the earlier formatter's output
or `LEVEL:  message`.

```php
use Hobosoft\Library\Logger\Formatters\NewlineInsertingFormatter;

$output->setFormatter(new NewlineInsertingFormatter());
$logger->info('Hi');
// INFO:  Hi\n
```

To write your own, for example a JSON-lines formatter, see
[Extending the library](extending.md#formatters).
