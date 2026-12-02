<?php

use Hobosoft\Library\Output\StreamOutput;
use Hobosoft\Library\Logger\CascadeBuilder;
use Hobosoft\Library\Logger\Contracts\LogLevel;
use Hobosoft\Library\Logger\Exceptions\InvalidArgumentException;
use Hobosoft\Library\Logger\Handlers\OutputHandler;
use Hobosoft\Library\Logger\Handlers\ProcessorHandler;
use Hobosoft\Library\Logger\Logger;
use Psr\Log\LoggerInterface;

it('is a PSR-3 logger', function () {
    $logger = new Logger(new CollectingWriter());

    expect($logger)->toBeInstanceOf(LoggerInterface::class)
        ->and($logger->asPsrLogger())->toBe($logger);
});

it('passes logged items to its writer', function () {
    $logger = new Logger($out = new CollectingWriter());
    $logger->error('broken', ['id' => 1]);

    expect($out->items[0]->level)->toBe(LogLevel::Error)
        ->and($out->items[0]->message)->toBe('broken')
        ->and($out->items[0]->context)->toBe(['id' => 1]);
});

it('accepts levels as PSR names, integers or enums', function (mixed $level) {
    $logger = new Logger($out = new CollectingWriter());
    $logger->log($level, 'm');

    expect($out->items[0]->level)->toBe(LogLevel::Critical);
})->with(['critical', 500, LogLevel::Critical]);

it('passes a copy of logged LogItems', function () {
    $logger = new Logger($out = new CollectingWriter());
    $logger->log($item = logItem('direct'));

    expect($out->items[0])->not->toBe($item)
        ->and($out->items[0]->message)->toBe('direct');
});

it('rejects invalid levels', function () {
    (new Logger(new CollectingWriter()))->log(1.5, 'm');
})->throws(InvalidArgumentException::class);

it('prints with a line formatter by default', function () {
    $logger = new Logger();

    expect($logger->getWriter())->toBeInstanceOf(ProcessorHandler::class);
    ob_start();
    $logger->info('hello');
    expect(ob_get_clean())->toBe("[0] INFO: default: hello \n");
});

it('wraps an output in an output handler', function () {
    $stream = fopen('php://memory', 'w+');
    $logger = new Logger(new StreamOutput($stream, decorated: false));
    $logger->info('hello');

    rewind($stream);
    expect($logger->getWriter())->toBeInstanceOf(OutputHandler::class)
        ->and(stream_get_contents($stream))->toBe("[0] INFO: default: hello \n");
});

it('builds its writer from a factory closure', function () {
    $logger = new Logger(fn(Logger $logger) => new CascadeBuilder());
    $writer = $logger->getWriter();
    $writer->setOutputDestination($out = new CollectingWriter());
    $logger->info('hi');

    expect($writer)->toBeInstanceOf(CascadeBuilder::class)
        ->and($writer->getImitatedHandler())->toBeInstanceOf(ProcessorHandler::class)
        ->and($out->messages())->toBe(['hi']);
});

it('rejects factories that do not return a handler', function () {
    new Logger(fn() => new stdClass());
})->throws(InvalidArgumentException::class);

it('can add timestamps', function (bool $viaProcessorHandler) {
    $writer = $out = new CollectingWriter();
    if ($viaProcessorHandler) {
        $writer = new ProcessorHandler('p');
        $writer->setOutputDestination($out);
    }
    $logger = new Logger($writer, showTimestamps: true);
    $logger->info('hi');

    expect($out->items[0]->context['timestamp'])->toMatch('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/');
})->with(['plain writer' => false, 'processor handler' => true]);

it('flushes, closes and resets its writer and channels', function () {
    $logger = new Logger($out = new CollectingWriter());
    $logger->createChannel('app');

    $logger->flush();
    $logger->reset();
    $logger->close();

    expect([$out->flushed, $out->closed, $out->resets])->toBe([1, 1, 1])
        ->and($logger->getChannelNames())->toBe([]);
});

it('flushes and closes its writer on destruction', function () {
    $logger = new Logger($out = new CollectingWriter());
    unset($logger);

    expect([$out->flushed, $out->closed])->toBe([1, 1]);
});
