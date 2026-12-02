<?php

use Hobosoft\Library\Logger\CascadeBuilder;
use Hobosoft\Library\Logger\Contracts\Handlers\ProcessorInterface;
use Hobosoft\Library\Logger\Contracts\LogLevel;
use Hobosoft\Library\Logger\Filters\LevelFilter;
use Hobosoft\Library\Logger\Formatters\NewlineInsertingFormatter;
use Hobosoft\Library\Logger\Handlers\FilterHandler;
use Hobosoft\Library\Logger\Handlers\FormatterHandler;
use Hobosoft\Library\Logger\Handlers\PassthruHandler;
use Hobosoft\Library\Logger\Handlers\ProcessorHandler;
use Hobosoft\Library\Logger\LogItem;
use Hobosoft\Library\Logger\Processors\ChannelProcessor;
use Hobosoft\Library\Logger\Processors\TagProcessor;

describe('cascade outputs', function () {
    it('falls back to the shared null handler without an output destination', function () {
        $handler = new PassthruHandler('p');

        expect($handler->hasOutputDestination())->toBeFalse()
            ->and($handler->isCascadeEnd())->toBeTrue()
            ->and($handler->getOutputDestination())->toBe(CascadeBuilder::getNullHandler())
            ->and($handler->handle(logItem()))->toBeFalse();
    });

    it('forwards items to the output destination untouched', function () {
        $handler = new PassthruHandler('p');
        $handler->setOutputDestination($out = new CollectingWriter());
        $item = logItem('hi');

        expect($handler->handle($item))->toBeTrue()
            ->and($handler->isCascadeEnd())->toBeFalse()
            ->and($out->items)->toBe([$item]);
    });

    it('propagates flush, close and reset down the cascade', function () {
        $first = new PassthruHandler('first');
        $first->setOutputDestination($second = new ProcessorHandler('second'));
        $second->setOutputDestination($out = new CollectingWriter());

        $first->flush();
        $first->close();
        $first->reset();

        expect([$out->flushed, $out->closed, $out->resets])->toBe([1, 1, 1]);
    });

    it('is named', function () {
        $handler = new PassthruHandler('p');
        $handler->setName('renamed');

        expect($handler->getName())->toBe('renamed');
    });

    it('handles batches item by item', function () {
        $handler = new PassthruHandler();
        $handler->setOutputDestination($out = new CollectingWriter());
        $handler->handleBatch([logItem('a'), logItem('b')]);

        expect($out->messages())->toBe(['a', 'b']);
    });
});

describe('ProcessorHandler', function () {
    it('runs items through its processors before forwarding them', function () {
        $handler = new ProcessorHandler('p', [new ChannelProcessor('app'), new TagProcessor(['t'])]);
        $handler->setOutputDestination($out = new CollectingWriter());
        $handler->handle(logItem());

        expect($out->items[0]->context)->toBe(['tags' => ['t'], 'channel' => 'app']);
    });

    it('accepts a single processor or a factory closure', function () {
        $made = 0;
        $handler = new ProcessorHandler('p', function () use (&$made) {
            $made++;
            return new ChannelProcessor('lazy');
        });
        $handler->pushProcessor(new TagProcessor(['t']));
        $handler->setOutputDestination($out = new CollectingWriter());

        $handler->handle(logItem());
        $handler->handle(logItem());

        expect($made)->toBe(1)
            ->and($out->items[1]->context)->toBe(['tags' => ['t'], 'channel' => 'lazy']);
    });

    it('runs the most recently pushed processor first', function () {
        $order = new ArrayObject();
        $recorder = fn(string $name) => new class($name, $order) implements ProcessorInterface {
            public function __construct(private string $name, private ArrayObject $order) {}
            public function process(LogItem $item): LogItem { $this->order[] = $this->name; return $item; }
            public function processBatch(array $items): array { return $items; }
        };
        $handler = (new ProcessorHandler('p'))->pushProcessor($recorder('a'))->pushProcessor($recorder('b'));
        $handler->handle(logItem());

        expect($order->getArrayCopy())->toBe(['b', 'a'])
            ->and($handler->popProcessor())->toBeInstanceOf(ProcessorInterface::class);
    });

    it('throws when popping from an empty processor stack', function () {
        (new ProcessorHandler('p'))->popProcessor();
    })->throws(LogicException::class);
});

describe('FilterHandler', function () {
    it('only forwards items every filter accepts', function () {
        $handler = new FilterHandler('f', [new LevelFilter(LogLevel::Warning), fn() => new LevelFilter(maxLevel: LogLevel::Error)]);
        $handler->setOutputDestination($out = new CollectingWriter());

        expect($handler->handle(logItem('info', LogLevel::Info)))->toBeFalse()
            ->and($handler->handle(logItem('warning', LogLevel::Warning)))->toBeTrue()
            ->and($handler->handle(logItem('critical', LogLevel::Critical)))->toBeFalse()
            ->and($out->messages())->toBe(['warning']);
    });
});

describe('FormatterHandler', function () {
    it('formats items before forwarding them', function () {
        $handler = new FormatterHandler('f', new NewlineInsertingFormatter());
        $handler->setOutputDestination($out = new CollectingWriter());
        $handler->handle(logItem('hi'));

        expect($out->items[0]->formatted)->toBe("INFO:  hi\n");
    });
});
