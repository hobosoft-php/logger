<?php

namespace Hobosoft\Library\Logger\Processors;

use DateTimeImmutable;
use Hobosoft\Library\Logger\LogItem;

class TimestampProcessor extends AbstractProcessor
{
    const string DATETIME_FORMAT = 'Y-m-d H:i:s';

    public function __construct(private bool $asUnixTimestamp = false)
    {
    }

    public function process(LogItem $item): LogItem
    {
        $item->context['timestamp'] = $this->formatTimestamp(new DateTimeImmutable());
        return $item;
    }

    public function formatTimestamp(DateTimeImmutable|int|string $ts): string|int
    {
        $date = match (true) {
            $ts instanceof DateTimeImmutable => $ts,
            is_int($ts) => (new DateTimeImmutable())->setTimestamp($ts),
            default => new DateTimeImmutable($ts),
        };
        return $this->asUnixTimestamp ? $date->getTimestamp() : $date->format(self::DATETIME_FORMAT);
    }
}
