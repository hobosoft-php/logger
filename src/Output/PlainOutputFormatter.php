<?php

namespace Hobosoft\Library\Logger\Output;

use Hobosoft\Library\Output\Formatter\OutputFormatterInterface;
use Hobosoft\Library\Output\Formatter\OutputFormatterStyleInterface;
use InvalidArgumentException;

/**
 * Leaves messages unchanged. Registered when no other output formatter is available, so output
 * objects can be constructed without the console component. Log records are written with
 * OUTPUT_RAW, which does not ask this formatter to style them.
 */
class PlainOutputFormatter implements OutputFormatterInterface
{
    private bool $decorated = false;

    /** @var array<string, OutputFormatterStyleInterface> */
    private array $styles = [];

    public function setDecorated(bool $decorated): void
    {
        $this->decorated = $decorated;
    }

    public function isDecorated(): bool
    {
        return $this->decorated;
    }

    public function setStyle(string $name, OutputFormatterStyleInterface $style): void
    {
        $this->styles[$name] = $style;
    }

    public function hasStyle(string $name): bool
    {
        return isset($this->styles[$name]);
    }

    public function getStyle(string $name): OutputFormatterStyleInterface
    {
        return $this->styles[$name] ?? throw new InvalidArgumentException(sprintf('Style "%s" is not defined.', $name));
    }

    public function format(?string $message): ?string
    {
        return $message;
    }
}
