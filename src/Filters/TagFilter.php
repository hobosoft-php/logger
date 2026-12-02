<?php

namespace Hobosoft\Library\Logger\Filters;

use Hobosoft\Library\Logger\Contracts\Handlers\FilterInterface;
use Hobosoft\Library\Logger\LogItem;

class TagFilter implements FilterInterface
{
    /** Accept items carrying at least one of the tags. */
    const int MODE_INCLUDE_TAGS = 0;
    /** Accept items missing at least one of the tags. */
    const int MODE_EXCLUDE_TAGS = 1;

    /** @var string[] */
    protected array $tags;

    public function __construct(
        string|array $tags,
        protected int $mode = self::MODE_INCLUDE_TAGS,
    ) {
        $this->tags = (array) $tags;
    }

    public function accept(LogItem $item): bool
    {
        $itemTags = $item->context['tags'] ?? [];
        $wantPresent = ($this->mode === self::MODE_INCLUDE_TAGS);
        foreach ($this->tags as $tag) {
            if (in_array($tag, $itemTags, true) === $wantPresent) {
                return true;
            }
        }
        return false;
    }
}
