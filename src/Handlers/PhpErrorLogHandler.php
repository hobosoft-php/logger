<?php

namespace Hobosoft\Library\Logger\Handlers;

use Hobosoft\Library\Logger\Contracts\HandlerOptions\FormattableInterface;
use Hobosoft\Library\Logger\Contracts\Handlers\FormatterInterface;
use Hobosoft\Library\Logger\Contracts\Traits\FormattableHandlerTrait;
use Hobosoft\Library\Logger\Formatters\LineFormatter;
use Hobosoft\Library\Logger\LogItem;

/**
 * Writes each formatted item with error_log().
 */
class PhpErrorLogHandler extends AbstractHandler implements FormattableInterface
{
    use FormattableHandlerTrait;

    public const int OPERATING_SYSTEM = 0;
    public const int SAPI = 4;

    /**
     * @param int  $messageType    Where the error should go: one of the OPERATING_SYSTEM or SAPI constants.
     * @param bool $expandNewlines If true, each line of a multi-line message is written as a separate entry.
     *
     * @throws \InvalidArgumentException If an unsupported message type is given.
     */
    public function __construct(
        protected int $messageType = self::OPERATING_SYSTEM,
        protected bool $expandNewlines = false,
    ) {
        if (in_array($messageType, self::getAvailableTypes(), true) === false) {
            throw new \InvalidArgumentException(sprintf('The given message type "%s" is not supported', $messageType));
        }
    }

    /**
     * @return int[]
     */
    public static function getAvailableTypes(): array
    {
        return [
            self::OPERATING_SYSTEM,
            self::SAPI,
        ];
    }

    public function handle(LogItem $item): bool
    {
        $message = (string) $this->formatRecord($item);
        $lines = $this->expandNewlines ? preg_split('{[\r\n]+}', $message, flags: PREG_SPLIT_NO_EMPTY) : [rtrim($message, "\r\n")];
        foreach ($lines as $line) {
            error_log($line, $this->messageType);
        }
        return true;
    }

    protected function getDefaultFormatter(): FormatterInterface
    {
        return new LineFormatter(format: '%channel%.%level_name%: %message% %context%');
    }
}
