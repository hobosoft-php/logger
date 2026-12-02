<?php

use Hobosoft\Library\Logger\Contracts\LogLevel;
use Hobosoft\Library\Logger\Filters\ChannelFilter;
use Hobosoft\Library\Logger\Filters\LevelFilter;
use Hobosoft\Library\Logger\Filters\NoFilter;
use Hobosoft\Library\Logger\Filters\TagFilter;

describe('NoFilter', function () {
    it('accepts everything', function () {
        expect((new NoFilter())->accept(logItem(level: LogLevel::Debug)))->toBeTrue();
    });
});

describe('LevelFilter', function () {
    it('accepts all levels by default', function (LogLevel $level) {
        expect((new LevelFilter())->accept(logItem(level: $level)))->toBeTrue();
    })->with(LogLevel::cases());

    it('accepts only levels within the inclusive range', function () {
        $filter = new LevelFilter(LogLevel::Notice, LogLevel::Error);

        expect($filter->accept(logItem(level: LogLevel::Info)))->toBeFalse()
            ->and($filter->accept(logItem(level: LogLevel::Notice)))->toBeTrue()
            ->and($filter->accept(logItem(level: LogLevel::Warning)))->toBeTrue()
            ->and($filter->accept(logItem(level: LogLevel::Error)))->toBeTrue()
            ->and($filter->accept(logItem(level: LogLevel::Critical)))->toBeFalse();
    });

    it('accepts int and PSR string bounds', function () {
        $filter = new LevelFilter('warning', 400);

        expect($filter->accept(logItem(level: LogLevel::Notice)))->toBeFalse()
            ->and($filter->accept(logItem(level: LogLevel::Warning)))->toBeTrue()
            ->and($filter->accept(logItem(level: LogLevel::Critical)))->toBeFalse();
    });
});

describe('ChannelFilter', function () {
    it('accepts items from listed channels', function () {
        $filter = new ChannelFilter(['app', 'db']);

        expect($filter->accept(logItem(context: ['channel' => 'db'])))->toBeTrue()
            ->and($filter->accept(logItem(context: ['channel' => 'http'])))->toBeFalse();
    });

    it('accepts a single channel name as a string', function () {
        expect((new ChannelFilter('app'))->accept(logItem(context: ['channel' => 'app'])))->toBeTrue();
    });

    it('treats items without a channel as the default channel', function () {
        expect((new ChannelFilter('default'))->accept(logItem()))->toBeTrue()
            ->and((new ChannelFilter('app'))->accept(logItem()))->toBeFalse();
    });

    it('can exclude listed channels instead', function () {
        $filter = new ChannelFilter(['db'], excludeChannelsInArray: true);

        expect($filter->accept(logItem(context: ['channel' => 'db'])))->toBeFalse()
            ->and($filter->accept(logItem(context: ['channel' => 'app'])))->toBeTrue();
    });
});

describe('TagFilter', function () {
    it('includes items carrying any of the tags', function () {
        $filter = new TagFilter(['sql', 'cache']);

        expect($filter->accept(logItem(context: ['tags' => ['cache']])))->toBeTrue()
            ->and($filter->accept(logItem(context: ['tags' => ['http']])))->toBeFalse()
            ->and($filter->accept(logItem(context: ['tags' => []])))->toBeFalse();
    });

    it('treats items without tags as having none', function () {
        expect((new TagFilter('sql'))->accept(logItem()))->toBeFalse()
            ->and((new TagFilter('sql', TagFilter::MODE_EXCLUDE_TAGS))->accept(logItem()))->toBeTrue();
    });

    it('accepts a single tag as a string', function () {
        expect((new TagFilter('sql'))->accept(logItem(context: ['tags' => ['sql', 'slow']])))->toBeTrue();
    });

    it('in exclude mode accepts items missing any of the tags', function () {
        $filter = new TagFilter(['sql'], TagFilter::MODE_EXCLUDE_TAGS);

        expect($filter->accept(logItem(context: ['tags' => ['sql']])))->toBeFalse()
            ->and($filter->accept(logItem(context: ['tags' => ['http']])))->toBeTrue();
    });
});
