<?php

use Hobosoft\Library\Logger\Contracts\LogLevel;
use Hobosoft\Library\Logger\Formatters\LineFormatter;
use Hobosoft\Library\Logger\Formatters\NewlineInsertingFormatter;
use Hobosoft\Library\Logger\Formatters\PassthruFormatter;

describe('PassthruFormatter', function () {
    it('returns the item untouched', function () {
        $item = logItem('hi');

        expect((new PassthruFormatter())->format($item))->toBe($item)
            ->and($item->formatted)->toBeNull();
    });

    it('formats batches', function () {
        $items = [logItem('a'), logItem('b')];

        expect((new PassthruFormatter())->formatBatch($items))->toBe($items);
    });
});

describe('NewlineInsertingFormatter', function () {
    it('appends a newline to the string form', function () {
        $item = (new NewlineInsertingFormatter())->format(logItem('hi', LogLevel::Notice));

        expect($item->formatted)->toBe("NOTICE:  hi\n");
    });
});

describe('LineFormatter', function () {
    it('uses the simple format with defaults for channel and timestamp', function () {
        $item = logItem('hello');
        $result = (new LineFormatter())->format($item);

        expect($result)->toBe($item)
            ->and($item->formatted)->toBe("[0] INFO: default: hello \n");
    });

    it('pulls channel and timestamp out of the context and JSON-encodes the rest', function () {
        $item = (new LineFormatter())->format(logItem('hi', LogLevel::Warning, [
            'channel' => 'app',
            'timestamp' => '2026-01-01 00:00:00',
            'user' => 'bob',
            'ids' => [1, 2],
        ]));

        expect($item->formatted)->toBe("[2026-01-01 00:00:00] WARNING: app: hi {\"user\":\"bob\",\"ids\":[1,2]}\n");
    });

    it('replaces context placeholders and drops unknown ones', function () {
        $item = (new LineFormatter(format: '%message% %context.user%|%context.missing%'))
            ->format(logItem('m', context: ['user' => 'bob']));

        expect($item->formatted)->toBe('m bob|');
    });

    it('truncates the level name', function () {
        $item = (new LineFormatter(maxLevelNameLength: 3))->format(logItem('m', LogLevel::Emergency));

        expect($item->formatted)->toBe("[0] EME: default: m \n");
    });

    it('normalizes dates, exceptions and objects in context', function () {
        $item = (new LineFormatter(format: '%context%'))->format(logItem(context: [
            'at' => new DateTimeImmutable('2026-10-18 12:34:56.789'),
            'error' => new RuntimeException('bad', 7),
            'obj' => new class implements JsonSerializable {
                public function jsonSerialize(): array { return ['k' => 'v']; }
            },
        ]));
        $context = json_decode($item->formatted, true);

        expect($context['at'])->toBe('2026-10-18 12:34:56.789')
            ->and($context['error'])->toMatchArray(['class' => RuntimeException::class, 'message' => 'bad', 'code' => 7])
            ->and($context['obj'])->toBe(['JsonSerializable@anonymous' => ['k' => 'v']]);
    });

    it('stringifies scalars, nulls and booleans', function () {
        $formatter = new LineFormatter();

        expect($formatter->stringify(null))->toBe('NULL')
            ->and($formatter->stringify(true))->toBe('true')
            ->and($formatter->stringify(42))->toBe('42')
            ->and($formatter->stringify(['a' => 1]))->toBe('{"a":1}');
    });

    it('flattens newlines when inline line breaks are disallowed', function () {
        expect((new LineFormatter(allowInlineLineBreaks: false))->stringify("a\nb\r\nc"))->toBe('a b c')
            ->and((new LineFormatter())->stringify("a\nb"))->toBe("a\nb");
    });

    it('limits normalization of large arrays', function () {
        $item = (new LineFormatter(format: '%context%'))->format(logItem(context: ['list' => range(1, 60)]));
        $list = json_decode($item->formatted, true)['list'];

        expect($list)->toHaveCount(51)
            ->and($list['...'])->toBe('Over 50 items (60 total), aborting normalization');
    });
});
