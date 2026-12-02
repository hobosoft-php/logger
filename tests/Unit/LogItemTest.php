<?php

use Hobosoft\Library\Logger\Contracts\LogLevel;
use Hobosoft\Library\Logger\LogItem;

it('is created with level, message and context', function () {
    $item = LogItem::create(LogLevel::Warning, 'disk low', ['free' => 10]);

    expect($item->level)->toBe(LogLevel::Warning)
        ->and($item->message)->toBe('disk low')
        ->and($item->context)->toBe(['free' => 10])
        ->and($item->formatted)->toBeNull();
});

it('converts to an array', function () {
    expect(logItem('hi', LogLevel::Error, ['a' => 1])->toArray())->toBe([
        'level' => 400,
        'level_name' => 'ERROR',
        'message' => 'hi',
        'context' => ['a' => 1],
    ]);
});

it('casts to a default string and caches it in formatted', function () {
    $item = logItem('boom', LogLevel::Critical);

    expect((string) $item)->toBe('CRITICAL:  boom')
        ->and($item->formatted)->toBe('CRITICAL:  boom');
});

it('casts to the formatted string when one is set', function () {
    $item = logItem('boom');
    $item->formatted = 'custom output';

    expect((string) $item)->toBe('custom output');
});

it('supports array access to its properties', function () {
    $item = logItem('hi', LogLevel::Info, ['a' => 1]);

    expect(isset($item['message']))->toBeTrue()
        ->and(isset($item['formatted']))->toBeFalse()
        ->and($item['message'])->toBe('hi')
        ->and($item['level'])->toBe(LogLevel::Info);

    $item['context'] = ['b' => 2];
    expect($item->context)->toBe(['b' => 2]);
});

it('keeps level and message readonly', function () {
    $item = logItem('hi');
    $item->message = 'changed';
})->throws(Error::class);
