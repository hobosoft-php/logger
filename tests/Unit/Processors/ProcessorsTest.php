<?php

use Hobosoft\Library\Logger\Processors\ChannelProcessor;
use Hobosoft\Library\Logger\Processors\HostnameProcessor;
use Hobosoft\Library\Logger\Processors\TagProcessor;
use Hobosoft\Library\Logger\Processors\TimestampProcessor;

it('adds the channel to the context', function () {
    $item = (new ChannelProcessor('db'))->process(logItem(context: ['channel' => 'old', 'x' => 1]));

    expect($item->context)->toBe(['channel' => 'db', 'x' => 1]);
});

it('adds the hostname to the context', function () {
    expect((new HostnameProcessor())->process(logItem())->context['hostname'])->toBe(gethostname());
});

it('adds the current timestamp to the context', function () {
    $item = (new TimestampProcessor())->process(logItem());

    expect($item->context['timestamp'])->toMatch('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/');
});

it('formats arbitrary timestamps', function () {
    expect((new TimestampProcessor())->formatTimestamp('2026-10-18 01:02:03.456'))->toBe('2026-10-18 01:02:03');
});

it('can produce unix timestamps', function () {
    $processor = new TimestampProcessor(asUnixTimestamp: true);

    expect($processor->formatTimestamp(1700000000))->toBe(1700000000)
        ->and($processor->formatTimestamp('@1700000000'))->toBe(1700000000)
        ->and($processor->process(logItem())->context['timestamp'])->toBeInt()->toBeGreaterThanOrEqual(time() - 1);
});

it('sets, adds and applies tags', function () {
    $processor = (new TagProcessor(['a']))->addTags(['b', 'c']);
    expect($processor->process(logItem())->context['tags'])->toBe(['a', 'b', 'c']);

    $processor->setTags(['z']);
    expect($processor->process(logItem())->context['tags'])->toBe(['z']);
});

it('processes batches', function () {
    $items = (new ChannelProcessor('app'))->processBatch([logItem('a'), logItem('b')]);

    expect(array_map(fn($i) => $i->context['channel'], $items))->toBe(['app', 'app']);
});
