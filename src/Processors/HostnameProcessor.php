<?php

namespace Hobosoft\Library\Logger\Processors;

use Hobosoft\Library\Logger\LogItem;

class HostnameProcessor extends AbstractProcessor
{
    protected ?string $hostname = null;

    public function process(LogItem $item): LogItem
    {
        $item->context['hostname'] = $this->hostname ??= (string) gethostname();
        return $item;
    }
}
