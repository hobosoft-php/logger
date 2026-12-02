<?php

namespace Hobosoft\Library\Logger\Processors;

use Hobosoft\Library\Logger\LogItem;

class TagProcessor extends AbstractProcessor
{
    public function __construct(
        private array $tags = []
    ) {
    }

    public function addTags(array $tags = []): self
    {
        $this->tags = array_merge($this->tags, $tags);
        return $this;
    }

    public function setTags(array $tags = []): self
    {
        $this->tags = $tags;
        return $this;
    }

    public function process(LogItem $item): LogItem
    {
        $item->context['tags'] = $this->tags;
        return $item;
    }
}
