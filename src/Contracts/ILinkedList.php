<?php

declare(strict_types=1);

namespace Zack\PhpDsAlgo\Contracts;



/**
 * A linked list of values, shared by SingleLinkedList, CircularLinkedList and
 * DoublyLinkedList. All three behave the same for every method below.
 *
 * - Mutable: methods that change the list do it in place and return $this, so
 *   calls can be chained. map() and filter() return a new list and leave this
 *   one unchanged.
 * - Values, not nodes: no method returns a node.
 * - Values are compared with GeneralArrayAlgorithms::equals(): strict ===,
 *   except that NAN matches NAN. So '1' does not match 1, null does not match
 *   0, a stored NAN can be found, removed and compared, and objects match only
 *   when they are the same instance. Only a NAN stored directly as a value is
 *   special: an array value holding NAN is compared with ===.
 * - Indexes are 0-based: 0 is the first value, getLength() - 1 the last.
 * - Errors are \InvalidArgumentException with a message from
 *   \Zack\PhpDsAlgo\Constants\ErrorMessages: LINKEDLIST_IS_EMPTY,
 *   INDEX_OUT_OF_BOUND, NO_NODE_WITH_THIS_VALUE (and, for the factories,
 *   LINKEDLIST_VALUES_NOT_A_LIST / LINKEDLIST_INVALID_NODE).
 * - Iteration rule: the list must not be changed while it is being iterated,
 *   by foreach or inside a map()/filter()/reduce() callback. A change made
 *   there makes the iteration throw
 *   \Zack\PhpDsAlgo\Exception\ConcurrentModificationException at its next
 *   step; the change itself is kept. This holds at every step, for foreach
 *   and for the callbacks alike.
 * - Compare two lists with equals(), not with == (PHP's operators compare the
 *   nodes and can fail with a fatal Error). Equality is by value and across
 *   implementations: lists of different types holding the same values in the
 *   same order are equal.
 */
interface ILinkedList
{
    /**
     * True when $other holds the same values in the same order, compared with
     * === (NAN matches NAN). $other can be any ILinkedList, also of another list type; a list is
     * always equal to itself. Neither list is changed.
     *
     * Contract (decided): equality is by value only, across implementations.
     * A SingleLinkedList, a CircularLinkedList and a DoublyLinkedList holding
     * the same values in the same order are equal, because their internal
     * links (previous, the circular tail) are never visible through the public
     * API. The relation is symmetric. To also require the same type, use
     * `$a::class === $b::class && $a->equals($b)`.
     */
    public function equals(ILinkedList $other): bool;
    // Meta
    /**
     * Number of values in the list.
     */
    public function getLength(): int;
    /**
     * True when the list holds no values (getLength() === 0).
     */
    public function isEmpty(): bool;

    // Iterator
    /**
     * Yields the values (not the nodes), head to tail, keyed 0, 1, 2, …
     * Fail-fast: changing the list during the loop throws at the next step
     * (some changes near the end of the loop are not detected yet).
     *
     * @return \Traversable<int, mixed>
     * @throws \Zack\PhpDsAlgo\Exception\ConcurrentModificationException if the list is changed during the loop
     */
    public function getIterator(): \Traversable;

    // Creation. The other factories (of(), fromIterable(), fromNodes(),
    // ofObjects()) exist in all three lists but are not declared here.
    /**
     * Creates an empty list.
     */
    public static function empty(): self;

    // Insertions
    /**
     * Adds $value before the first value. Changes this list.
     */
    public function prepend(mixed $value): self;
    /**
     * Adds $value after the last value. Changes this list.
     */
    public function append(mixed $value): self;
    /**
     * Inserts $value at $index, from 0 to getLength(): 0 prepends and
     * getLength() appends. Changes this list.
     *
     * @throws \InvalidArgumentException INDEX_OUT_OF_BOUND if $index < 0 or $index > getLength()
     */
    public function insert(mixed $value, int $index): self;
    /**
     * Inserts $value immediately before the first occurrence of $target.
     * Changes this list.
     *
     * @throws \InvalidArgumentException LINKEDLIST_IS_EMPTY if the list is empty,
     *                                   NO_NODE_WITH_THIS_VALUE if $target is not in the list
     */
    public function insertBefore(mixed $target, mixed $value): self;
    /**
     * Inserts $value immediately after the first occurrence of $target.
     * Changes this list.
     *
     * @throws \InvalidArgumentException LINKEDLIST_IS_EMPTY if the list is empty,
     *                                   NO_NODE_WITH_THIS_VALUE if $target is not in the list
     */
    public function insertAfter(mixed $target, mixed $value): self;

    // Removal
    /**
     * Removes the first occurrence of $value. Changes this list.
     *
     * @throws \InvalidArgumentException LINKEDLIST_IS_EMPTY if the list is empty,
     *                                   NO_NODE_WITH_THIS_VALUE if $value is not in the list
     */
    public function removeByValue(mixed $value): self;
    /**
     * Removes the value at $index, from 0 to getLength() - 1. Changes this list.
     *
     * @throws \InvalidArgumentException INDEX_OUT_OF_BOUND if $index is out of range (also on an empty list)
     */
    public function removeAt(int $index): self;
    /**
     * Removes the first value. Changes this list.
     *
     * @throws \InvalidArgumentException LINKEDLIST_IS_EMPTY if the list is empty
     */
    public function removeHead(): self;
    /**
     * Removes the last value. Changes this list.
     *
     * @throws \InvalidArgumentException LINKEDLIST_IS_EMPTY if the list is empty
     */
    public function removeTail(): self;
    /**
     * Removes every value. Changes this list. On an empty list it does nothing
     * (no exception, not counted as a change).
     *
     * @return $this the same list, now empty
     */
    public function clear(): self;
    /**
     * Removes every value except the first. Changes this list. On an empty
     * list it does nothing (no exception, not counted as a change).
     *
     * @return $this the same list, with at most its first value
     */
    public function clearAndKeepHead(): self;

    // Access
    /**
     * Returns the value at $index, from 0 to getLength() - 1 (not the node;
     * null if null was stored).
     *
     * @throws \InvalidArgumentException LINKEDLIST_IS_EMPTY if the list is empty,
     *                                   INDEX_OUT_OF_BOUND if $index is out of range
     */
    public function get(int $index): mixed;
    /**
     * Returns the last value (not the node).
     *
     * @throws \InvalidArgumentException LINKEDLIST_IS_EMPTY if the list is empty
     */
    public function getTail(): mixed;
    /**
     * True when the list holds $value; false otherwise, also on an empty list.
     * Never throws.
     */
    public function contains(mixed $value): bool;
    /**
     * Returns the index (0-based) of the first occurrence of $value, or -1
     * if $value is not in the list. Never throws for a missing value.
     *
     * @return int the index, or -1 when not found
     * @throws \InvalidArgumentException LINKEDLIST_IS_EMPTY if the list is empty
     */
    public function indexOf(mixed $value): int;

    // Transformations
    /**
     * Reverses the order of the values. Changes this list. On an empty list it
     * does nothing (no exception, not counted as a change).
     *
     * @return $this the same list, reversed
     */
    public function reverse(): self;
    /**
     * The values, head to tail (not the nodes), as a new array. An empty list
     * gives [].
     *
     * @return list<mixed>
     */
    public function toArray(): array;

    // Functional
    /**
     * Returns a new list with $fn($value) for every value; this list is not
     * changed.
     *
     * @throws \Zack\PhpDsAlgo\Exception\ConcurrentModificationException if $fn changes this list
     */
    public function map(callable $fn): self;
    /**
     * Returns a new list with the values for which $fn($value) is truthy;
     * this list is not changed.
     *
     * @throws \Zack\PhpDsAlgo\Exception\ConcurrentModificationException if $fn changes this list
     */
    public function filter(callable $fn): self;
    /**
     * Folds the values head to tail: $carry = $fn($carry, $value), starting
     * from $initial. Returns $initial for an empty list.
     *
     * @throws \Zack\PhpDsAlgo\Exception\ConcurrentModificationException if $fn changes this list
     */
    public function reduce(callable $fn, mixed $initial = null): mixed;
}
