<?php

namespace Hobosoft\Logger\Writers;

/**
 * Appends each formatted item to a file.
 */
class FileWriter extends StreamWriter
{
    public function __construct(
        string $name,
        protected string $filename,
    ) {
        parent::__construct($filename, $name);
    }
}
