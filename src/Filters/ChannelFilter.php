<?php

namespace Hobosoft\Library\Logger\Filters;

use Hobosoft\Library\Logger\Contracts\Handlers\FilterInterface;
use Hobosoft\Library\Logger\LogItem;

class ChannelFilter implements FilterInterface
{
    /** @var string[] */
    protected array $channels;

    /**
     * Items without a channel in their context are treated as being on the 'default' channel.
     */
    public function __construct(
        string|array $channels = [],
        protected bool $excludeChannelsInArray = false,
    ) {
        $this->channels = (array) $channels;
    }

    public function accept(LogItem $item): bool
    {
        $isListed = in_array($item->context['channel'] ?? 'default', $this->channels, true);
        return $this->excludeChannelsInArray ? !$isListed : $isListed;
    }
}
