<?php

use Hobosoft\Library\Output\OutputFormatterFactory;
use Hobosoft\Library\Logger\Output\PlainOutputFormatter;

/*
 * The console component registers its own formatter from its autoload files. Register a plain one
 * only when nothing else can supply one, so this file does not replace the console formatter.
 */
try {
    OutputFormatterFactory::create();
} catch (LogicException) {
    OutputFormatterFactory::set(static fn (): PlainOutputFormatter => new PlainOutputFormatter());
}
