<?php

namespace Zack\PhpDsAlgo\Contracts;

// Shared by SingleLinkedList, CircularLinkedList and DoublyLinkedList.
interface ILinkedList
{
    public function equals(ILinkedList $other): bool;
    // Meta
    public function getLength(): int;

    // Iterator
    public function getIterator(): \Traversable;

    // Creation (static methods cannot be enforced in interface in PHP)
    // so we only document them here, not enforce
    public static function empty(): self;

    // Insertions
    public function prepend(mixed $value): self;
    public function append(mixed $value): self;
    public function insert(mixed $value, int $index): self;
    public function insertBefore(mixed $target, mixed $value): self;
    public function insertAfter(mixed $target, mixed $value): self;

    // Removal
    public function removeByValue(mixed $value): self;
    public function removeAt(int $index): self;
    public function removeHead(): self;
    public function removeTail(): self;
    public function clear(): self;
    public function clearAndKeepHead(): self;

    // Access
    /**
     * Returns the value at $index (0-based), not the node. Previously returned
     * the SingleLinkedListNode.
     *
     * @throws \InvalidArgumentException if $index is out of range
     */
    public function get(int $index): mixed;
    /**
     * Returns the last value, not the node.
     *
     * @throws \InvalidArgumentException if the list is empty
     */
    public function getTail(): mixed;
    /**
     * Returns true when the list holds $value. Never returns false: a missing
     * value throws.
     *
     * @throws \InvalidArgumentException if the list is empty or $value is not found
     */
    public function contains(mixed $value): bool;
    public function indexOf(mixed $value): int;

    // Transformations
    public function reverse(): self;
    /**
     * The values, head to tail (not the nodes).
     *
     * @return list<mixed>
     */
    public function toArray(): array;

    // Functional
    public function map(callable $fn): self;
    public function filter(callable $fn): self;
    public function reduce(callable $fn, mixed $initial = null): mixed;
}
