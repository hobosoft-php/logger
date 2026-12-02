<?php

use Hobosoft\Library\Output\CombinedOutput;
use Hobosoft\Library\Output\NullOutput;
use Hobosoft\Library\Output\StreamOutput;
use Hobosoft\Library\Logger\Contracts\LogLevel;
use Hobosoft\Library\Logger\Filters\LevelFilter;
use Hobosoft\Library\Logger\Formatters\LineFormatter;
use Hobosoft\Library\Logger\Formatters\NewlineInsertingFormatter;
use Hobosoft\Library\Logger\Handlers\AbstractHandler;
use Hobosoft\Library\Logger\Handlers\BufferHandler;
use Hobosoft\Library\Logger\Handlers\FilterHandler;
use Hobosoft\Library\Logger\Handlers\GroupHandler;
use Hobosoft\Library\Logger\Handlers\OutputHandler;
use Hobosoft\Library\Logger\Handlers\PhpErrorLogHandler;
use Hobosoft\Library\Logger\LogItem;

describe('OutputHandler', function () {
    it('writes formatted items to php://output', function () {
        $handler = (new OutputHandler(new StreamOutput(fopen('php://output', 'w'), decorated: false)))
            ->setFormatter(new NewlineInsertingFormatter());

        ob_start();
        $handler->handle(logItem('hi'));
        expect(ob_get_clean())->toBe("INFO:  hi\n");
    });

    it('resolves formatter factories once', function () {
        $made = 0;
        $handler = (new OutputHandler(new NullOutput()))->setFormatter(function () use (&$made) {
            $made++;
            return new NewlineInsertingFormatter();
        });

        expect($handler->getFormatter())->toBe($handler->getFormatter())
            ->and($made)->toBe(1);
    });

    it('writes formatted items to a stream and leaves it open', function () {
        $stream = fopen('php://memory', 'w+');
        $handler = (new OutputHandler(new StreamOutput($stream, decorated: false)))
            ->setFormatter(new LineFormatter(format: "%message%\n"));
        $handler->handle(logItem('a'));
        $handler->handle(logItem('b'));
        $handler->close();

        rewind($stream);
        expect(stream_get_contents($stream))->toBe("a\nb\n");
    });

    it('appends formatted items to a file', function () {
        $path = tempnam(sys_get_temp_dir(), 'logger-test-');
        file_put_contents($path, "existing\n");
        $stream = fopen($path, 'a');
        $handler = (new OutputHandler(new StreamOutput($stream, decorated: false)))
            ->setFormatter(new NewlineInsertingFormatter());
        $handler->handle(logItem('one'));
        $handler->handle(logItem('two', LogLevel::Error));
        $handler->close();

        expect(file_get_contents($path))->toBe("existing\nINFO:  one\nERROR:  two\n");
        fclose($stream);
        unlink($path);
    });

    it('writes the same text to every output of a combined output', function () {
        $a = fopen('php://memory', 'w+');
        $b = fopen('php://memory', 'w+');
        $handler = (new OutputHandler(new CombinedOutput([
            new StreamOutput($a, decorated: false),
            new StreamOutput($b, decorated: false),
        ])))->setFormatter(new LineFormatter(format: "%message%\n"));

        $handler->handle(logItem('hi'));
        rewind($a);
        rewind($b);

        expect(stream_get_contents($a))->toBe("hi\n")
            ->and(stream_get_contents($b))->toBe("hi\n");
    });
});

describe('NullOutput', function () {
    it('swallows items', function () {
        expect((new OutputHandler(new NullOutput()))->handle(logItem()))->toBeTrue();
    });
});

describe('BufferHandler', function () {
    it('holds items until flushed, then passes them on as a batch', function () {
        $buffer = new BufferHandler('buffer');
        $buffer->setOutputDestination($out = new CollectingWriter());
        $buffer->handle(logItem('a'));
        $buffer->handle(logItem('b'));

        expect($out->items)->toBe([]);

        $buffer->flush();
        expect($out->batches)->toHaveCount(1)
            ->and($out->messages())->toBe(['a', 'b'])
            ->and($out->flushed)->toBe(1)
            ->and($buffer->getItems())->toBe([]);
    });

    it('flushes automatically when full', function () {
        $buffer = new BufferHandler('buffer', maxLines: 2);
        $buffer->setOutputDestination($out = new CollectingWriter());
        $buffer->handle(logItem('a'));
        $buffer->handle(logItem('b'));
        $buffer->handle(logItem('c'));

        expect($out->messages())->toBe(['a', 'b'])
            ->and(array_map(fn($i) => $i->message, $buffer->getItems()))->toBe(['c']);
    });

    it('keeps only the most recent items without an output destination', function () {
        $buffer = new BufferHandler('buffer', maxLines: 2);
        foreach (['a', 'b', 'c'] as $m) {
            $buffer->handle(logItem($m));
        }

        expect(array_map(fn($i) => $i->message, $buffer->getItems()))->toBe(['b', 'c']);
    });

    it('flushes before closing and resetting', function () {
        $buffer = new BufferHandler('buffer');
        $buffer->setOutputDestination($out = new CollectingWriter());

        $buffer->handle(logItem('a'));
        $buffer->close();
        $buffer->handle(logItem('b'));
        $buffer->reset();

        expect($out->messages())->toBe(['a', 'b'])
            ->and([$out->closed, $out->resets])->toBe([1, 1]);
    });

    it('can be cleared', function () {
        $buffer = new BufferHandler('buffer');
        $buffer->handle(logItem());
        $buffer->clear();

        expect($buffer->getItems())->toBe([]);
    });
});

describe('GroupHandler', function () {
    it('passes a copy of each item to every handler', function () {
        $group = new GroupHandler([$a = new CollectingWriter(), $b = new CollectingWriter()]);

        expect($group->handle($item = logItem('hi')))->toBeTrue()
            ->and($a->messages())->toBe(['hi'])
            ->and($b->messages())->toBe(['hi'])
            ->and($a->items[0])->not->toBe($item);
    });

    it('reports unhandled items', function () {
        expect((new GroupHandler([]))->handle(logItem()))->toBeFalse();
    });

    it('flushes, closes and resets handlers that support it', function () {
        $plain = new class extends AbstractHandler {
            public function handle(LogItem $item): bool
            {
                return true;
            }
        };
        $group = new GroupHandler([$a = new CollectingWriter(), $b = new CollectingWriter(), $plain]);
        $group->flush();
        $group->close();
        $group->reset();

        expect([$a->flushed, $a->closed, $a->resets, $b->flushed, $b->closed, $b->resets])->toBe([1, 1, 1, 1, 1, 1]);
    });

    it('lets one branch filter items before they reach an output', function () {
        $errors = new FilterHandler('errors', new LevelFilter(LogLevel::Error));
        $errors->setOutputDestination($kept = new CollectingWriter());
        $group = new GroupHandler([$errors, $dropped = new CollectingWriter()]);

        expect($group->handle(logItem('info')))->toBeTrue()
            ->and($group->handle(logItem('error', LogLevel::Error)))->toBeTrue()
            ->and($kept->messages())->toBe(['error'])
            ->and($dropped->messages())->toBe(['info', 'error']);
    });
});

describe('PhpErrorLogHandler', function () {
    beforeEach(function () {
        $this->path = tempnam(sys_get_temp_dir(), 'logger-test-');
        $this->previous = ini_set('error_log', $this->path);
    });
    afterEach(function () {
        ini_set('error_log', $this->previous);
        @unlink($this->path);
    });

    it('writes formatted items to the PHP error log', function () {
        (new PhpErrorLogHandler())->handle(logItem('hi', LogLevel::Error, ['channel' => 'app']));

        expect(file_get_contents($this->path))->toContain('app.ERROR: hi');
    });

    it('can expand newlines into separate entries', function () {
        (new PhpErrorLogHandler(expandNewlines: true))->handle(logItem("one\ntwo"));

        expect(file($this->path, FILE_IGNORE_NEW_LINES))->toHaveCount(2);
    });

    it('rejects unsupported message types', function () {
        new PhpErrorLogHandler(3);
    })->throws(InvalidArgumentException::class);
});
