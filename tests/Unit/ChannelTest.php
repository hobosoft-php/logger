<?php

use Hobosoft\Library\Logger\Channel;
use Hobosoft\Library\Logger\Contracts\LogLevel;
use Hobosoft\Library\Logger\Exceptions\ChannelAlreadyCreatedException;
use Hobosoft\Library\Logger\Logger;
use Hobosoft\Library\Logger\Processors\TagProcessor;

beforeEach(function () {
    $this->out = new CollectingWriter();
    $this->logger = new Logger($this->out);
});

it('tags items with the channel name', function () {
    $channel = $this->logger->createChannel('db');
    $channel->warning('slow query', ['ms' => 900]);

    $item = $this->out->items[0];
    expect($item->level)->toBe(LogLevel::Warning)
        ->and($item->message)->toBe('slow query')
        ->and($item->context)->toBe(['ms' => 900, 'channel' => 'db']);
});

it('runs its own processors', function () {
    $channel = $this->logger->createChannel('db');
    $channel->pushProcessor(new TagProcessor(['sql']));
    $channel->info('q');

    expect($this->out->items[0]->context)->toEqual(['channel' => 'db', 'tags' => ['sql']]);
});

it('is created through the logger', function () {
    $channel = Channel::create($this->logger, 'app');

    expect($channel)->toBeInstanceOf(Channel::class)
        ->and($channel->getName())->toBe('app')
        ->and($this->logger->getChannelNames())->toBe(['app']);
});

it('cannot be created twice', function () {
    $this->logger->createChannel('app');
    $this->logger->createChannel('app');
})->throws(ChannelAlreadyCreatedException::class);

it('is reused by getChannel', function () {
    expect($this->logger->getChannel('app'))->toBe($this->logger->getChannel('app'));
});

it('stops logging once closed', function () {
    $channel = $this->logger->createChannel('app');
    $channel->close();
    $channel->error('lost');

    expect($channel->isClosed())->toBeTrue()
        ->and($this->logger->getChannelNames())->toBe([])
        ->and($this->out->messages())->toBe(["Channel:  log channel 'app' is closed."])
        ->and($this->out->items[0]->level)->toBe(LogLevel::Notice);
});
