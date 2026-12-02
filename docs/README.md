# Hobosoft Logger documentation

1. [Getting started](getting-started.md): install the library and log your first messages.
2. [Core concepts](concepts.md): log items, log levels, the cascade and its lifecycle.
3. [Logger and channels](logger-and-channels.md): the `Logger` class, PSR-3 usage and channels.
4. [Processors](processors.md): enrich records with timestamps, hostnames, tags and more.
5. [Filters](filters.md): decide which records continue, by level, channel or tag.
6. [Formatters](formatters.md): turn records into text with `LineFormatter` and friends.
7. [Handlers](handlers.md): the processing, filtering and formatting steps of a cascade.
8. [Output](output.md): send records through `hobosoft/output`, or buffer, fan out and call `error_log()`.
9. [Cascade builder](cascade-builder.md): assemble and inspect a cascade through one object.
10. [Extending the library](extending.md): write your own processors, filters, formatters and outputs.
11. [Recipes](recipes.md): complete setups for common situations.

## Class map

| Namespace                    | Classes                                                                                                                                                      |
|------------------------------|--------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `Hobosoft\Library\Logger`            | `Logger`, `Channel`, `LogItem`, `CascadeBuilder`                                                                                                             |
| `Hobosoft\Library\Logger\Contracts`  | `LogLevel`, `LoggerInterface`, `ChannelInterface`, plus the `Handlers\*`, `HandlerOptions\*` and `Traits\*` building blocks                                  |
| `Hobosoft\Library\Logger\Processors` | `AbstractProcessor`, `ChannelProcessor`, `HostnameProcessor`, `TagProcessor`, `TimestampProcessor`                                                           |
| `Hobosoft\Library\Logger\Filters`    | `LevelFilter`, `ChannelFilter`, `TagFilter`, `NoFilter`                                                                                                      |
| `Hobosoft\Library\Logger\Formatters` | `AbstractFormatter`, `LineFormatter`, `PassthruFormatter`, `NewlineInsertingFormatter`                                                                       |
| `Hobosoft\Library\Logger\Handlers`   | `AbstractHandler`, `ProcessorHandler`, `FilterHandler`, `FormatterHandler`, `PassthruHandler`, `OutputHandler`, `BufferHandler`, `GroupHandler`, `PhpErrorLogHandler` |
| `Hobosoft\Library\Logger\Output`     | `PlainOutputFormatter` (used only when no other output formatter is registered)                                                                              |
| `Hobosoft\Library\Logger\Exceptions` | `InvalidArgumentException`, `ChannelAlreadyCreatedException`                                                                                                 |
