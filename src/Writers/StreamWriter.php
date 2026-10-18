<?php

namespace Hobosoft\Logger\Writers;

use Hobosoft\Logger\LogItem;

/**
 * Writes each formatted item to a stream.  When given a URL or path the stream is opened in
 * append mode on first write and closed again by close(); a given resource is never closed.
 */
class StreamWriter extends AbstractWriter
{
    /** @var resource|null */
    protected $stream = null;
    protected ?string $url = null;

    /**
     * @param resource|string $stream
     */
    public function __construct(mixed $stream, ?string $name = null)
    {
        $this->name = $name;
        if (is_resource($stream)) {
            $this->stream = $stream;
        } elseif (is_string($stream)) {
            $this->url = $stream;
        } else {
            throw new \InvalidArgumentException('A stream must be a resource or a string.');
        }
    }

    public function handle(LogItem $item): bool
    {
        fwrite($this->getStream(), (string) $this->formatRecord($item));
        return true;
    }

    public function flush(): void
    {
        if (is_resource($this->stream)) {
            fflush($this->stream);
        }
    }

    public function close(): void
    {
        if ($this->url !== null && is_resource($this->stream)) {
            fclose($this->stream);
        }
        $this->stream = null;
    }

    /**
     * @return resource
     */
    protected function getStream()
    {
        if (is_resource($this->stream)) {
            return $this->stream;
        }
        if ($this->url === null) {
            throw new \LogicException('The stream was closed and cannot be reopened.');
        }
        $error = 'unknown error';
        set_error_handler(function (int $code, string $message) use (&$error): bool {
            $error = $message;
            return true;
        });
        try {
            $stream = fopen($this->url, 'a');
        } finally {
            restore_error_handler();
        }
        if ($stream === false) {
            throw new \UnexpectedValueException("The stream '{$this->url}' could not be opened: " . $error);
        }
        return $this->stream = $stream;
    }
}
