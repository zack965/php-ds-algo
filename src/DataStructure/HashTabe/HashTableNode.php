<?php

declare(strict_types=1);

namespace Zack\PhpDsAlgo\DataStructure\HashTabe;

class HashTableNode
{
    private mixed $value;
    private ?int $originalIndex;

    public function __construct(mixed $value, ?int $originalIndex = null)
    {
        $this->value = $value;
        $this->originalIndex = $originalIndex;
    }

    public function getValue(): mixed
    {
        return $this->value;
    }

    public function getOriginalIndex(): ?int
    {
        return $this->originalIndex;
    }
}
