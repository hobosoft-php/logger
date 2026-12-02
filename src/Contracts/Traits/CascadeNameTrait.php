<?php

namespace Hobosoft\Library\Logger\Contracts\Traits;

trait CascadeNameTrait
{
    protected ?string $name = null;

    public function __construct(?string $name = null)
    {
        $this->name = $name;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }
}
