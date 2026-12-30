<?php

namespace Zack\PhpDsAlgo\DataStructure\HashTabe;

use Closure;
use Countable;
use InvalidArgumentException;
use IteratorAggregate;
use Traversable;
use Zack\PhpDsAlgo\Contracts\IHashTable;

/**
 * A hash table using separate chaining.
 *
 * It stores values, not key/value pairs: each value is its own key, and
 * duplicates are allowed. Each entry is a `HashTableNode` holding the value
 * and an optional original index. Lookups hash the value to one bucket and
 * compare the entries there with `===`.
 *
 * @template T
 *
 * @implements IHashTable<T>
 */
class HashTable implements IHashTable, IteratorAggregate, Countable
{
    /**
     * The table: an array of buckets, each holding {@see HashTableNode}
     * instances that wrap the stored values.
     *
     * Each bucket is keyed by int but is not guaranteed to be a contiguous
     * list: {@see delete()} uses `unset()` rather than reindexing, so a
     * bucket's keys can have gaps after a deletion.
     *
     * @var array<int, array<int, HashTableNode>>
     */
    private array $table;


    /**
     * Creates an empty table.
     *
     * @param int $capacity Initial number of buckets. It doubles on each resize.
     *
     * @throws InvalidArgumentException If the capacity is zero or negative.
     */
    public function __construct(
        private int $capacity = 10,
    ) {
        if ($this->capacity <= 0) {
            throw new InvalidArgumentException(
                'Capacity must be greater than 0.'
            );
        }

        /** @var array<int, array<int, HashTableNode>> $table */
        $table = array_fill(0, $this->capacity, []);

        $this->table = $table;
    }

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
     * @throws InvalidArgumentException If the value cannot be hashed (a closure,
     *  a resource, or an array that cannot be serialized).
     */
    public function insert(mixed $value, ?int $originalIndex = null): void
    {
        $this->addToBucket($value, $originalIndex);


        $loadFactor = $this->getLoadFactor();


        if ($loadFactor > 0.7) {
            $this->resize();
        }
    }

    /**
     * Turns a value into the string that `tableHash()` hashes.
     *
     * Strings are used as they are, objects are identified by `spl_object_id()`,
     * and other values (int, float, bool, null, array) by `serialize()`. The
     * string only selects a bucket; lookups compare values with `===`.
     *
     * @param T $value
     *
     * @throws InvalidArgumentException If the value cannot be hashed (a closure,
     *  a resource, or an array that cannot be serialized).
     */
    private function serializeKey(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        if (is_resource($value)) {
            throw new InvalidArgumentException(
                'Resources cannot be used as hash table values.'
            );
        }
        if ($value instanceof Closure) {
            throw new InvalidArgumentException(
                'Closures cannot be used as hash table values.'
            );
        }
        if (is_object($value)) {
            return 'object:' . spl_object_id($value);
        }
        if (is_float($value) && $value === 0.0) {
            // Canonicalize -0.0 to 0.0: `-0.0 === 0.0` is true in PHP (the
            // comparison this class uses for all equality checks), but
            // serialize() encodes them differently ("d:-0;" vs "d:0;"),
            // which would otherwise put them in different buckets and break
            // hasValue()/delete()/getValuePosition()/update() for one of them.
            $value = 0.0;
        }

        try {
            return serialize($value);
        } catch (\Throwable $e) {
            throw new InvalidArgumentException(
                sprintf('Value of type %s cannot be hashed.', get_debug_type($value)),
                previous: $e
            );
        }
    }

    /**
     * Returns the bucket index of a value for the current capacity, taken from
     * the first 8 hex characters of the xxh3 hash of `serializeKey()`.
     *
     * @param T $value
     *
     * @throws InvalidArgumentException If the value cannot be hashed (a closure,
     *  a resource, or an array that cannot be serialized).
     */
    private function tableHash(mixed $value): int
    {
        $hash = hash('xxh3', $this->serializeKey($value));

        // Convert the hexadecimal hash into an integer.
        $hashInteger = hexdec(substr($hash, 0, 8));

        // Map the hash to a valid bucket index.
        return $hashInteger % $this->capacity;
    }

    /**
     * Removes one occurrence of a value.
     *
     * The value is matched with `===`. If it was inserted several times, only
     * the first entry found is removed. Capacity never shrinks.
     *
     * @param T $value The value to remove.
     *
     * @throws InvalidArgumentException If the value cannot be hashed (a closure,
     *  a resource, or an array that cannot be serialized).
     *
     * @return bool True if an entry was removed, false if the value was not found.
     */
    public function delete(mixed $value): bool
    {
        $index = $this->tableHash($value);
        /** @var array<int, HashTableNode> $bucket Bucket containing HashTableNode instances. */
        $bucket = $this->table[$index];
        foreach ($bucket as $itemIndex => $item) {
            if ($item->getValue() === $value) {
                unset($this->table[$index][$itemIndex]);
                return true;
            }
        }
        return false;
    }

    /**
     * Tells whether a value is stored in the table.
     *
     * The match is strict (`===`): `1`, `'1'` and `true` are different values,
     * and two objects match only if they are the same instance.
     *
     * @param T $value The value to look for.
     *
     * @throws InvalidArgumentException If the value cannot be hashed (a closure,
     *  a resource, or an array that cannot be serialized).
     *
     * @return bool True if at least one entry matches.
     */
    public function hasValue(mixed $value): bool
    {
        $index = $this->tableHash($value);

        /** @var array<int, HashTableNode> $bucket Bucket containing HashTableNode instances. */
        // does this mean bucket : hashtablenode[] as a normal array ?
        $bucket = $this->table[$index];
        foreach ($bucket as $item) {
            if ($item->getValue() === $value) {
                return true;
            }
        }
        return false;
    }

    /**
     * Reports where a value is stored.
     *
     * If the value was inserted several times, the first entry in its bucket is
     * reported. A position is only valid until the next change to the table:
     * resizing moves entries between buckets.
     *
     * @param T $value The value to look for, matched with `===`.
     *
     * @throws InvalidArgumentException If the value cannot be hashed (a closure,
     *  a resource, or an array that cannot be serialized).
     *
     * @return array{bucketIndex: int, itemIndex: int, originalIndex: int|null}|false
     *  `bucketIndex` is the bucket holding the value, `itemIndex` its key inside
     *  that bucket (keys can have gaps after deletions), and `originalIndex` the
     *  number passed to `insert()`, or null if none was passed. False if the
     *  value is not found.
     */
    public function getValuePosition(mixed $value): bool|array
    {
        $index = $this->tableHash($value);

        /** @var array<int, HashTableNode> $bucket Bucket containing HashTableNode instances. */
        // does this mean bucket : hashtablenode[] as a normal array ?
        $bucket = $this->table[$index];
        foreach ($bucket as $itemIndex => $item) {
            if ($item->getValue() === $value) {

                return [
                    "bucketIndex" => $index,
                    "itemIndex" => $itemIndex,
                    "originalIndex" => $item->getOriginalIndex() ?? null,
                ];
            }
        }
        return false;
    }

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
     * @throws InvalidArgumentException If either value cannot be hashed. The
     *  table is left unchanged.
     *
     * @return bool True if a value was replaced, false if `$oldValue` was not
     *  found (`$newValue` is then not inserted).
     */
    public function update(mixed $oldValue, mixed $newValue): bool
    {
        $position = $this->getValuePosition($oldValue);

        if ($position === false) {
            return false;
        }

        $newIndex = $this->tableHash($newValue);
        $originalIndex = $position["originalIndex"] ?? null;
        unset(
            $this->table[$position['bucketIndex']][$position['itemIndex']]
        );
        $newNode = new HashTableNode($newValue, $originalIndex);

        $this->table[$newIndex][] = $newNode;

        return true;
    }

    /**
     * Returns the number of buckets (not the number of stored values).
     */
    public function getCapacity(): int
    {
        return $this->capacity;
    }

    /**
     * Returns the number of stored entries, counting duplicates.
     *
     * Runs in O(capacity) because it adds up the size of every bucket.
     */
    public function getSize(): int
    {
        $size = 0;

        foreach ($this->table as $bucket) {
            $size += count($bucket);
        }

        return $size;
    }

    /**
     * Appends a value to its bucket without checking the load factor.
     *
     * @param T $value
     * @param int|null $originalIndex Stored next to the value.
     *
     * @throws InvalidArgumentException If the value cannot be hashed (a closure,
     *  a resource, or an array that cannot be serialized).
     */
    private function addToBucket(mixed $value, ?int $originalIndex = null): void
    {
        $index = $this->tableHash($value);
        $node = new HashTableNode($value, $originalIndex);

        $this->table[$index][] = $node;
    }

    /**
     * Doubles the capacity and moves every entry into its new bucket.
     *
     * Values and their original indexes are preserved; bucket positions are not.
     * `insert()` calls this when the load factor goes above 0.7. It can also be
     * called directly to grow the table ahead of a large batch.
     */
    public function resize(): void
    {

        $oldTable = $this->table;
        $this->capacity *= 2;

        $this->table = array_fill(0, $this->capacity, []);

        foreach ($oldTable as $bucket) {
            foreach ($bucket as $node) {
                $this->addToBucket($node->getValue(), $node->getOriginalIndex());
            }
        }
    }

    /**
     * Removes every value and keeps the current capacity.
     */
    public function clear(): void
    {
        $this->table = array_fill(0, $this->capacity, []);
    }

    /**
     * Removes every value and sets the capacity back to 10, even if the table
     * was constructed with another capacity.
     */
    public function reset(): void
    {
        $this->capacity = 10;
        $this->table = array_fill(0, $this->capacity, []);
    }

    /**
     * Returns the value if it is stored, null otherwise.
     *
     * Values are their own keys, so this returns the argument itself. A stored
     * `null` cannot be told apart from a missing value: use `hasValue()` for that.
     *
     * @param T $value The value to look for, matched with `===`.
     *
     * @throws InvalidArgumentException If the value cannot be hashed (a closure,
     *  a resource, or an array that cannot be serialized).
     *
     * @return T|null
     */
    public function getValue(mixed $value): mixed
    {
        return $this->hasValue($value) ? $value : null;
    }

    /**
     * Returns every stored value, duplicates included.
     *
     * Values are ordered by bucket, then by position inside the bucket. This is
     * not the insertion order, and it can change after a resize. Original
     * indexes are not included.
     *
     * @return list<T>
     */
    public function getAllValues(): array
    {
        /** @var list<T> $values */
        $values = [];
        foreach ($this->table as $buckets) {
            foreach ($buckets as $bucket) {
                $values[] = $bucket->getValue();
            }
        }
        return $values;
    }

    /**
     * Returns `getSize() / getCapacity()`, the average number of entries per bucket.
     */
    public function getLoadFactor(): float
    {
        return $this->getSize() / $this->capacity;
    }

    /**
     * Tells whether the table holds no values.
     */
    public function isEmpty(): bool
    {
        return $this->getSize() == 0;
    }

    /**
     * Iterates over every stored value, in the order of `getAllValues()`, so
     * that `foreach ($table as $value)` works.
     *
     * The values are copied when iteration starts, so changing the table inside
     * the loop does not affect the loop.
     *
     * @return Traversable<int, T>
     */
    public function getIterator(): Traversable
    {
        yield from $this->getAllValues();
    }

    /**
     * Same as `getSize()`; makes `count($table)` work.
     */
    public function count(): int
    {
        return $this->getSize();
    }

    public function countOf(mixed $value): int
    {
        return 0;
    }

    public function deleteAll(mixed $value): int
    {
        return 0;
    }

    public function getOriginalIndexes(mixed $value): array
    {
        return [];
    }

    public function insertMany(iterable $values): void
    {
    }
}
