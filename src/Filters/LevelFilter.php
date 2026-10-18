<?php

namespace Hobosoft\Logger\Filters;

use Hobosoft\Logger\Contracts\Handlers\FilterInterface;
use Hobosoft\Logger\Contracts\LogLevel;
use Hobosoft\Logger\LogItem;

class LevelFilter implements FilterInterface
{
    protected LogLevel $minLevel;
    protected LogLevel $maxLevel;

    public function __construct(
        int|string|LogLevel $minLevel = LogLevel::Debug,
        int|string|LogLevel $maxLevel = LogLevel::Emergency,
    ) {
        $this->minLevel = LogLevel::fromMixed($minLevel);
        $this->maxLevel = LogLevel::fromMixed($maxLevel);
    }

    public function accept(LogItem $item): bool
    {
        return $this->minLevel->includes($item->level) && !$item->level->isHigherThan($this->maxLevel);
    }
}
