<?php

namespace Hobosoft\Logger\Processors;

use Hobosoft\Logger\LogItem;

class ChannelProcessor extends AbstractProcessor
{
    public function __construct(
        protected string $channel,
    ) {
    }

    public function process(LogItem $item): LogItem
    {
        $item->context['channel'] = $this->channel;
        return $item;
    }
}
