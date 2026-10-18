<?php

use Hobosoft\Logger\Contracts\LogLevel;
use Hobosoft\Logger\Filters\LevelFilter;
use Hobosoft\Logger\Formatters\LineFormatter;
use Hobosoft\Logger\Formatters\NewlineInsertingFormatter;
use Hobosoft\Logger\Processors\ChannelProcessor;
use Hobosoft\Logger\Writers\BufferWriter;
use Hobosoft\Logger\Writers\FileWriter;
use Hobosoft\Logger\Writers\FilterWriterWrapper;
use Hobosoft\Logger\Writers\GroupWriter;
use Hobosoft\Logger\Writers\NullWriter;
use Hobosoft\Logger\Writers\PhpErrorLogWriter;
use Hobosoft\Logger\Writers\PrintWriter;
use Hobosoft\Logger\Writers\ProcessorWriterWrapper;
use Hobosoft\Logger\Writers\StreamWriter;

describe('NullWriter', function () {
    it('swallows items', function () {
        expect((new NullWriter())->handle(logItem()))->toBeTrue();
    });
});

describe('PrintWriter', function () {
    it('prints formatted items', function () {
        $writer = (new PrintWriter())->setFormatter(new NewlineInsertingFormatter());

        ob_start();
        $writer->handle(logItem('hi'));
        expect(ob_get_clean())->toBe("INFO:  hi\n");
    });

    it('resolves formatter factories once', function () {
        $made = 0;
        $writer = (new PrintWriter())->setFormatter(function () use (&$made) {
            $made++;
            return new NewlineInsertingFormatter();
        });

        expect($writer->getFormatter())->toBe($writer->getFormatter())
            ->and($made)->toBe(1);
    });
});

describe('StreamWriter', function () {
    it('writes formatted items to a resource and leaves it open', function () {
        $stream = fopen('php://memory', 'w+');
        $writer = (new StreamWriter($stream))->setFormatter(new LineFormatter(format: "%message%\n"));
        $writer->handle(logItem('a'));
        $writer->handle(logItem('b'));
        $writer->close();

        rewind($stream);
        expect(stream_get_contents($stream))->toBe("a\nb\n");
    });

    it('rejects streams that are neither resources nor strings', function () {
        new StreamWriter(42);
    })->throws(InvalidArgumentException::class);

    it('reports streams that cannot be opened', function () {
        (new StreamWriter('/nonexistent-dir/x.log'))->handle(logItem());
    })->throws(UnexpectedValueException::class);
});

describe('FileWriter', function () {
    beforeEach(fn() => $this->path = tempnam(sys_get_temp_dir(), 'logger-test-'));
    afterEach(fn() => @unlink($this->path));

    it('appends formatted items to the file', function () {
        file_put_contents($this->path, "existing\n");
        $writer = (new FileWriter('file', $this->path))->setFormatter(new NewlineInsertingFormatter());
        $writer->handle(logItem('one'));
        $writer->handle(logItem('two', LogLevel::Error));
        $writer->close();

        expect(file_get_contents($this->path))->toBe("existing\nINFO:  one\nERROR:  two\n")
            ->and($writer->getName())->toBe('file');
    });

    it('reopens the file after being closed', function () {
        $writer = (new FileWriter('file', $this->path))->setFormatter(new NewlineInsertingFormatter());
        $writer->handle(logItem('one'));
        $writer->close();
        $writer->handle(logItem('two'));
        $writer->close();

        expect(file_get_contents($this->path))->toBe("INFO:  one\nINFO:  two\n");
    });
});

describe('BufferWriter', function () {
    it('holds items until flushed, then passes them on as a batch', function () {
        $buffer = new BufferWriter('buffer');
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
        $buffer = new BufferWriter('buffer', maxLines: 2);
        $buffer->setOutputDestination($out = new CollectingWriter());
        $buffer->handle(logItem('a'));
        $buffer->handle(logItem('b'));
        $buffer->handle(logItem('c'));

        expect($out->messages())->toBe(['a', 'b'])
            ->and(array_map(fn($i) => $i->message, $buffer->getItems()))->toBe(['c']);
    });

    it('keeps only the most recent items without an output destination', function () {
        $buffer = new BufferWriter('buffer', maxLines: 2);
        foreach (['a', 'b', 'c'] as $m) {
            $buffer->handle(logItem($m));
        }

        expect(array_map(fn($i) => $i->message, $buffer->getItems()))->toBe(['b', 'c']);
    });

    it('flushes before closing and resetting', function () {
        $buffer = new BufferWriter('buffer');
        $buffer->setOutputDestination($out = new CollectingWriter());

        $buffer->handle(logItem('a'));
        $buffer->close();
        $buffer->handle(logItem('b'));
        $buffer->reset();

        expect($out->messages())->toBe(['a', 'b'])
            ->and([$out->closed, $out->resets])->toBe([1, 1]);
    });

    it('can be cleared', function () {
        $buffer = new BufferWriter('buffer');
        $buffer->handle(logItem());
        $buffer->clear();

        expect($buffer->getItems())->toBe([]);
    });
});

describe('GroupWriter', function () {
    it('passes a copy of each item to every writer', function () {
        $group = new GroupWriter([$a = new CollectingWriter(), $b = new CollectingWriter()]);

        expect($group->handle($item = logItem('hi')))->toBeTrue()
            ->and($a->messages())->toBe(['hi'])
            ->and($b->messages())->toBe(['hi'])
            ->and($a->items[0])->not->toBe($item);
    });

    it('reports unhandled items', function () {
        expect((new GroupWriter([]))->handle(logItem()))->toBeFalse();
    });

    it('flushes, closes and resets every writer', function () {
        $group = new GroupWriter([$a = new CollectingWriter(), $b = new CollectingWriter(), new NullWriter()]);
        $group->flush();
        $group->close();
        $group->reset();

        expect([$a->flushed, $a->closed, $a->resets, $b->flushed, $b->closed, $b->resets])->toBe([1, 1, 1, 1, 1, 1]);
    });
});

describe('FilterWriterWrapper', function () {
    it('only passes accepted items to the wrapped writer', function () {
        $writer = new FilterWriterWrapper($out = new CollectingWriter(), new LevelFilter(LogLevel::Error));

        expect($writer->handle(logItem('info')))->toBeFalse()
            ->and($writer->handle(logItem('error', LogLevel::Error)))->toBeTrue();
        $writer->handleBatch([logItem('debug', LogLevel::Debug), logItem('alert', LogLevel::Alert)]);

        expect($out->messages())->toBe(['error', 'alert']);
    });

    it('resolves filter factories', function () {
        $writer = new FilterWriterWrapper($out = new CollectingWriter(), fn() => new LevelFilter(LogLevel::Error));
        $writer->handle(logItem('error', LogLevel::Error));

        expect($out->messages())->toBe(['error']);
    });

    it('rejects factories that do not return a filter', function () {
        (new FilterWriterWrapper(new CollectingWriter(), fn() => 'nope'))->handle(logItem());
    })->throws(RuntimeException::class);

    it('delegates lifecycle calls and formatting to the wrapped writer', function () {
        $writer = new FilterWriterWrapper($out = new CollectingWriter(), new LevelFilter());
        $writer->setFormatter($formatter = new LineFormatter());
        $writer->flush();
        $writer->close();
        $writer->reset();

        expect($out->getFormatter())->toBe($formatter)
            ->and($writer->getFormatter())->toBe($formatter)
            ->and($writer->getWrappedWriter())->toBe($out)
            ->and([$out->flushed, $out->closed, $out->resets])->toBe([1, 1, 1]);
    });
});

describe('ProcessorWriterWrapper', function () {
    it('processes items before passing them to the wrapped writer', function () {
        $writer = new ProcessorWriterWrapper($out = new CollectingWriter(), new ChannelProcessor('app'));
        $writer->handle(logItem('a'));
        $writer->handleBatch([logItem('b')]);

        expect(array_map(fn($i) => $i->context['channel'], $out->items))->toBe(['app', 'app']);
    });
});

describe('PhpErrorLogWriter', function () {
    beforeEach(function () {
        $this->path = tempnam(sys_get_temp_dir(), 'logger-test-');
        $this->previous = ini_set('error_log', $this->path);
    });
    afterEach(function () {
        ini_set('error_log', $this->previous);
        @unlink($this->path);
    });

    it('writes formatted items to the PHP error log', function () {
        (new PhpErrorLogWriter())->handle(logItem('hi', LogLevel::Error, ['channel' => 'app']));

        expect(file_get_contents($this->path))->toContain('app.ERROR: hi');
    });

    it('can expand newlines into separate entries', function () {
        (new PhpErrorLogWriter(expandNewlines: true))->handle(logItem("one\ntwo"));

        expect(file($this->path, FILE_IGNORE_NEW_LINES))->toHaveCount(2);
    });

    it('rejects unsupported message types', function () {
        new PhpErrorLogWriter(3);
    })->throws(InvalidArgumentException::class);
});
