<?php

use Hobosoft\Library\Logger\Contracts\LogLevel;
use Psr\Log\LogLevel as PsrLogLevel;

dataset('psr levels', [
    [LogLevel::Debug, PsrLogLevel::DEBUG, 'DEBUG'],
    [LogLevel::Info, PsrLogLevel::INFO, 'INFO'],
    [LogLevel::Notice, PsrLogLevel::NOTICE, 'NOTICE'],
    [LogLevel::Warning, PsrLogLevel::WARNING, 'WARNING'],
    [LogLevel::Error, PsrLogLevel::ERROR, 'ERROR'],
    [LogLevel::Critical, PsrLogLevel::CRITICAL, 'CRITICAL'],
    [LogLevel::Alert, PsrLogLevel::ALERT, 'ALERT'],
    [LogLevel::Emergency, PsrLogLevel::EMERGENCY, 'EMERGENCY'],
]);

it('converts to and from PSR level names', function (LogLevel $level, string $psr) {
    expect($level->toPsr())->toBe($psr)
        ->and(LogLevel::fromPsr($psr))->toBe($level);
})->with('psr levels');

it('has an uppercase display name', function (LogLevel $level, string $psr, string $name) {
    expect($level->getName())->toBe($name);
})->with('psr levels');

it('getName can describe another level', function () {
    expect(LogLevel::Debug->getName(LogLevel::Alert))->toBe('ALERT');
});

it('parses level names case-insensitively', function () {
    expect(LogLevel::fromString('WARNING'))->toBe(LogLevel::Warning)
        ->and(LogLevel::fromString('Error'))->toBe(LogLevel::Error);
});

it('throws on unknown PSR level names', function () {
    LogLevel::fromPsr('verbose');
})->throws(UnhandledMatchError::class);

it('resolves integer values', function () {
    expect(LogLevel::fromInt(400))->toBe(LogLevel::Error)
        ->and(LogLevel::fromInt(123))->toBeNull();
});

it('resolves mixed input', function (int|string|LogLevel $input) {
    expect(LogLevel::fromMixed($input))->toBe(LogLevel::Critical);
})->with([500, 'critical', LogLevel::Critical]);

it('resolves mixed level names case-insensitively', function () {
    expect(LogLevel::fromMixed('NOTICE'))->toBe(LogLevel::Notice);
});

it('throws on unknown integer levels', function () {
    LogLevel::fromMixed(123);
})->throws(ValueError::class);

it('normalizes strings and integers and passes enums through', function () {
    expect(LogLevel::normalize('info'))->toBe(LogLevel::Info)
        ->and(LogLevel::normalize(300))->toBe(LogLevel::Warning)
        ->and(LogLevel::normalize(LogLevel::Alert))->toBe(LogLevel::Alert);
});

it('orders levels by severity', function () {
    expect(LogLevel::Error->isHigherThan(LogLevel::Warning))->toBeTrue()
        ->and(LogLevel::Warning->isHigherThan(LogLevel::Error))->toBeFalse()
        ->and(LogLevel::Warning->isHigherThan(LogLevel::Warning))->toBeFalse()
        ->and(LogLevel::Debug->isLowerThan(LogLevel::Info))->toBeTrue()
        ->and(LogLevel::Info->isLowerThan(LogLevel::Info))->toBeFalse();
});

it('includes levels at or above itself', function () {
    expect(LogLevel::Warning->includes(LogLevel::Warning))->toBeTrue()
        ->and(LogLevel::Warning->includes(LogLevel::Emergency))->toBeTrue()
        ->and(LogLevel::Warning->includes(LogLevel::Info))->toBeFalse();
});
