<?php


namespace Zack\PhpDsAlgo\Contracts;

use Countable;
use IteratorAggregate;
use Traversable;

/**
 * A hash-based collection of values in which each value is its own key.
 *
 * Duplicates are allowed, and values are always compared with `===`.
 *
 * @template T
 *
 * @extends IteratorAggregate<int, T>
 */
interface IHashTable extends IteratorAggregate, Countable
{
    /**
     * Iterates over every stored value, in the order of `getAllValues()`, so
     * that `foreach ($table as $value)` works.
     *
     * The values are copied when iteration starts, so changing the table inside
     * the loop does not affect the loop.
     *
     * @return Traversable<int, T>
     */
    public function getIterator(): Traversable;

    /**
     * Same as `getSize()`; makes `count($table)` work.
     */
    public function count(): int;

    /**
     * Adds a value to the table.
     *
     * Duplicates are kept: inserting the same value twice stores two entries.
     * If the load factor (`getSize() / getCapacity()`) is above 0.7 after the
     * insert, the table is resized to double its capacity.
     *
     * @param T $value The value to store. It also acts as its own key.
     * @param int|null $originalIndex Optional position of the value in your own
     *  source data, returned later by `getValuePosition()`.
     *
     * @throws \InvalidArgumentException If the value cannot be hashed (a closure,
     *  a resource, or an array that cannot be serialized).
     */
    public function insert(mixed $value, ?int $originalIndex = null): void;

    /**
     * Removes one occurrence of a value.
     *
     * The value is matched with `===`. If it was inserted several times, only
     * the first entry found is removed. Capacity never shrinks.
     *
     * @param T $value The value to remove.
     *
     * @throws \InvalidArgumentException If the value cannot be hashed (a closure,
     *  a resource, or an array that cannot be serialized).
     *
     * @return bool True if an entry was removed, false if the value was not found.
     */
    public function delete(mixed $value): bool;

    /**
     * Replaces one occurrence of a value with another.
     *
     * The old value is matched with `===`, and only the first entry found is
     * replaced. The new entry goes to the end of the bucket that `$newValue`
     * hashes to, and keeps the original index of the entry it replaces. The
     * table is not resized.
     *
     * @param T $oldValue The value to look for.
     * @param T $newValue The value to store in its place.
     *
     * @throws \InvalidArgumentException If either value cannot be hashed. The
     *  table is left unchanged.
     *
     * @return bool True if a value was replaced, false if `$oldValue` was not
     *  found (`$newValue` is then not inserted).
     */
    public function update(mixed $oldValue, mixed $newValue): bool;

    /**
     * Tells whether a value is stored in the table.
     *
     * The match is strict (`===`): `1`, `'1'` and `true` are different values,
     * and two objects match only if they are the same instance.
     *
     * @param T $value The value to look for.
     *
     * @throws \InvalidArgumentException If the value cannot be hashed (a closure,
     *  a resource, or an array that cannot be serialized).
     *
     * @return bool True if at least one entry matches.
     */
    public function hasValue(mixed $value): bool;

    /**
     * Reports where a value is stored.
     *
     * If the value was inserted several times, the first entry in its bucket is
     * reported. A position is only valid until the next change to the table:
     * resizing moves entries between buckets.
     *
     * @param T $value The value to look for, matched with `===`.
     *
     * @throws \InvalidArgumentException If the value cannot be hashed (a closure,
     *  a resource, or an array that cannot be serialized).
     *
     * @return array{bucketIndex: int, itemIndex: int, originalIndex: int|null}|false
     *  `bucketIndex` is the bucket holding the value, `itemIndex` its key inside
     *  that bucket (keys can have gaps after deletions), and `originalIndex` the
     *  number passed to `insert()`, or null if none was passed. False if the
     *  value is not found.
     */
    public function getValuePosition(mixed $value): bool|array;

    /**
     * Returns the value if it is stored, null otherwise.
     *
     * Values are their own keys, so this returns the argument itself. A stored
     * `null` cannot be told apart from a missing value: use `hasValue()` for that.
     *
     * @param T $value The value to look for, matched with `===`.
     *
     * @throws \InvalidArgumentException If the value cannot be hashed (a closure,
     *  a resource, or an array that cannot be serialized).
     *
     * @return T|null
     */
    public function getValue(mixed $value): mixed;

    /**
     * Returns every stored value, duplicates included.
     *
     * Values are ordered by bucket, then by position inside the bucket. This is
     * not the insertion order, and it can change after a resize. Original
     * indexes are not included.
     *
     * @return list<T>
     */
    public function getAllValues(): array;

    /**
     * Returns the number of stored entries, counting duplicates.
     */
    public function getSize(): int;

    /**
     * Returns the number of buckets (not the number of stored values).
     */
    public function getCapacity(): int;

    /**
     * Returns `getSize() / getCapacity()`, the average number of entries per bucket.
     */
    public function getLoadFactor(): float;

    /**
     * Tells whether the table holds no values.
     */
    public function isEmpty(): bool;

    /**
     * Removes every value and keeps the current capacity.
     */
    public function clear(): void;

    /**
     * Removes every value and sets the capacity back to 10, even if the table
     * was created with another capacity.
     */
    public function reset(): void;

    /**
     * Doubles the capacity and moves every entry into its new bucket.
     *
     * Values and their original indexes are preserved; bucket positions are not.
     * `insert()` calls this when the load factor goes above 0.7. It can also be
     * called directly to grow the table ahead of a large batch.
     */
    public function resize(): void;

    /**
     * Counts the stored copies of a value, matched with `===`.
     *
     * @param T $value
     */
    public function countOf(mixed $value): int;

    /**
     * Removes every copy of a value, matched with `===`.
     *
     * @param T $value
     *
     * @return int Number of entries removed.
     */
    public function deleteAll(mixed $value): int;

    /**
     * Returns the original index of every copy of a value.
     *
     * @param T $value
     *
     * @return list<int>
     */
    public function getOriginalIndexes(mixed $value): array;

    /**
     * Adds several values to the table.
     *
     * @param iterable<T> $values
     */
    public function insertMany(iterable $values): void;
}
