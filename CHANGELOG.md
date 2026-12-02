# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project
adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

Records are delivered through `hobosoft/output` instead of the `Hobosoft\Library\Logger\Writers` namespace.
This release also makes the library self-contained and loadable. Previously `Logger` required an
uninstalled `hobosoft/config` package, and several writers extended classes that did not exist.

### Added

- `hobosoft/output` dependency. `Handlers\OutputHandler` formats a record and writes the string to
  an `OutputInterface` with `OUTPUT_RAW`. `Logger` accepts an `OutputInterface` and wraps it in an
  `OutputHandler` with a `LineFormatter`. The default logger writes to `php://output`.
- `Handlers\BufferHandler`, `Handlers\GroupHandler` and `Handlers\PhpErrorLogHandler`.
- `CascadeBuilder::getNullHandler()` returns the shared discarding handler: an `OutputHandler`
  around `NullOutput`.
- When no output formatter is registered, the logger registers `Output\PlainOutputFormatter` so
  `StreamOutput` and `NullOutput` can be constructed without the console component.
- `Writers\StreamWriter`: writes to a PHP stream resource or URL/path. Streams opened from a path
  are opened lazily in append mode, closed by `close()`, and reopened on the next write.
- `Writers\WriterWrapper`: abstract decorator that delegates handling, formatting and lifecycle
  calls to a wrapped writer. It is the base class of `FilterWriterWrapper` and
  `ProcessorWriterWrapper`.
- `Handlers\FilterHandler`: forwards an item down the cascade only if every filter accepts it.
- `BufferWriter::getItems()` returns the buffered items.
- `CascadeBuilder::isImitating()` and `CascadeBuilder::getImitatedHandler()`.
- `Channel::getName()` and `Channel::isClosed()`.
- `LoggerInterface::getChannel()` and `LoggerInterface::closeChannel()` are now part of the contract.
- `Logger` constructor option `showTimestamps` adds a `TimestampProcessor` to the cascade.
- `flush()`, `close()` and `reset()` now propagate through the whole cascade. Every cascading handler
  and writer forwards them to its output destination, and `CascadeBuilder` forwards them to the
  handler it imitates. Previously `Logger::close()` never reached a `BufferWriter` placed behind a
  `ProcessorHandler`.
- A Pest test suite covering levels, items, filters, formatters, processors, handlers, writers,
  channels, the cascade builder and the logger.
- `README.md`, this changelog, and documentation in `docs/`.

### Changed

- **BC break:** PHP 8.4 or newer is required.
- **BC break:** `Logger::__construct(HandlerInterface|OutputInterface|Closure|null $writer = null, bool $showTimestamps = false)`.
  The writer can be any `HandlerInterface`, not only a `ProcessorHandler` or `CascadeBuilder`.
  An `OutputInterface` is wrapped in an `OutputHandler` with a `LineFormatter`. A factory receives
  the `Logger` and may return either a handler or an output. The default destination is `php://output`
  through `StreamOutput`. The caller owns every stream; `close()` does not close it, and paths are
  not opened lazily.
- **BC break:** `CascadeBuilder::getNullWriter()` is now `getNullHandler()`.
- **BC break:** `CascadeBuilder::__construct()` no longer takes a logger argument (it was never used).
- **BC break:** `LineFormatter`'s `ignoreEmptyContextAndExtra` parameter was renamed to
  `ignoreEmptyContext`, because "extra" fields are not supported.
- **BC break:** `PhpErrorLogWriter::__construct(int $messageType = OPERATING_SYSTEM, bool $expandNewlines = false)`.
  The unused `$level` and `$bubble` parameters were removed.
- **BC break:** `FormatterInterface::format()` returns `LogItem` and `formatBatch()` returns `array`.
  `ProcessorInterface::process()` returns `LogItem` and `processBatch()` returns `array`.
- **BC break:** `CascadableOutputSingleInterface` no longer has `isCascadeStart()`.
  `getOutputDestination()` always returns a handler (the shared `getNullHandler()` when none is set).
- **BC break:** `FormattableInterface::getFormatter()` returns `FormatterInterface`; a formatter
  factory closure is resolved before it is returned.
- `Channel` requires a `Contracts\LoggerInterface` instead of any PSR-3 logger.
- `AbstractWriter` now provides the cascade output, naming and lifecycle behaviour, so concrete
  writers no longer repeat the traits.
- `FileWriter` is now a `StreamWriter`. It keeps the file open between writes instead of reopening
  it for every item, and it formats items before writing them.
- `FormatterHandler` takes a name, then forwards formatted items to its output destination instead
  of discarding them.
- `GroupWriter` gives each writer its own clone of the item, so one writer's formatting cannot leak
  into another's. Lifecycle calls only reach writers that support them.
- `BufferWriter` without an output destination keeps the most recent `maxLines` items instead of
  growing without limit.
- `FilterWriterWrapper` returns `false` from `handle()` for rejected items, and filters batches.
- `LogLevel::normalize()` and `LogLevel::fromMixed()` accept integers and case-insensitive names,
  and throw `ValueError` for unknown integer levels.
- `composer.json` requires PHP 8.3 or newer (typed class constants) and maps the `Tests\` namespace
  for development.

### Removed

- **BC break:** The `Hobosoft\Library\Logger\Writers` namespace and `Contracts\Handlers\WriterInterface`.
  Use `hobosoft/output` (`StreamOutput`, `ConsoleOutput`, `NullOutput`, `BufferedOutput`,
  `CombinedOutput`) with `OutputHandler`.
- **BC break:** `FilterWriterWrapper` and `ProcessorWriterWrapper`. Use `FilterHandler` and
  `ProcessorHandler`, with an `OutputHandler` as the destination. `GroupHandler` still fans a
  record out to branches that each format, filter or process it differently.
- `setOutputDestination()` no longer sends three diagnostic log items into the new destination.
- `Logger::__destruct()` no longer writes a channel dump to `ROOTPATH/var/debug-*/logger-dump.txt`.
- All debug output: `print`, `die`, `debug_print_backtrace()`, `CascadeBuilder::traceHandlers()`
  and `CascadeBuilder::dump()`.
- The `hobosoft/config` integration (`ConfigAwareInterface`, `Logger::setConfig()`) and the
  commented-out `Configuration` schema, with its `refconfig.yaml` and `test.yaml` samples.
- The `src/Test.php` scratch script and the unused `DumpVar` helper.
- The empty attribute classes `AsLogHandler`, `AsLogProcessor` and `WithMonologChannel`.
- `Registry` and `RegistryInterface` (unused).
- `EntrypointHandler` and `AbstractFilter` (empty or no-op).
- `CascadeOutputManyTrait`, `CascadableOutputManyInterface` and `CascadeInputTrait` (unused; the
  input-source list was never filled in).
- `ProcessorWriter` (use `ProcessorHandler`) and `FormattableWriter` (use `FormatterHandler`).
- `AbstractHandler::asHandler()`, `Channel::$writer` and `Channel::getWriter()`.

### Fixed

- `ProcessorHandler` crashed when given a single processor instead of an array.
- `pushProcessor([...])` pushed the array itself as one processor, which failed when processing.
- Logging with an integer level, e.g. `$logger->log(400, '...')`, raised a `TypeError`.
- `TagFilter` raised errors for items without a `tags` context entry.
- `TimestampProcessor` with `asUnixTimestamp: true` returned the string `'now'`.
- `LineFormatter` error paths read an instance property statically and called a non-existent
  `Monolog\Utils` class.
- `PhpErrorLogWriter` could not be instantiated (undefined `Level`, `Utils` and `LineFormatter`
  references, and no `handle()` method).
- `StdoutWriter`, `FilterWriterWrapper` and `ProcessorWriterWrapper` extended classes that did not
  exist.
- `PassthruHandler` overrode the naming constructor with an empty one, so its name could not be set.
- `Channel` added the channel name to the context twice.
- `ChannelFilter` and `TagFilter` now use strict comparisons.
