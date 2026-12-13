<?php

declare(strict_types=1);

namespace Zack\PhpDsAlgo\DataStructure\LinkedList\Single;

use InvalidArgumentException;
use IteratorAggregate;
use Zack\PhpDsAlgo\Algorithmes\GeneralArrayAlgorithms;
use Zack\PhpDsAlgo\Constants\ErrorMessages;
use Zack\PhpDsAlgo\Contracts\ILinkedList;
use Zack\PhpDsAlgo\Exception\ConcurrentModificationException;

/**
 * A mutable singly linked list.
 *
 * Build one with a static factory (empty(), of(), fromIterable(), fromNodes()).
 * Insert, remove, clear and reverse methods change this list in place and
 * return $this, so calls can be chained. map() and filter() return a new list
 * and leave this one unchanged.
 */
class SingleLinkedList implements IteratorAggregate, ILinkedList
{
    private int $modCount = 0;
    private ?SingleLinkedListNode $head = null;
    private int $length = 0;
    // Constructor
    private function __construct(?SingleLinkedListNode $head = null, int $length = 0)
    {
        $this->head = $head;
        $this->length = $length;
    }

    // Getters and Setters
    /**
     * Number of values in the list. O(1).
     */
    public function getLength(): int
    {
        return $this->length;
    }

    /**
     * Alias of fromNodes().
     *
     * @param array<mixed> $nodes each must be a SingleLinkedListNode
     * @throws InvalidArgumentException LINKEDLIST_INVALID_NODE if an element is not a SingleLinkedListNode
     */
    public static function ofObjects(array $nodes): self
    {
        return self::fromNodes($nodes);
    }


    /**
     * Yields the values (not the nodes), head to tail, keyed 0, 1, 2, …
     *
     * Fail-fast: if the list is changed during the loop, the next step throws
     * ConcurrentModificationException; the change itself is kept. This holds
     * at every step, including a change made while the last value is visited.
     *
     * @return \Traversable<int, mixed>
     * @throws \Zack\PhpDsAlgo\Exception\ConcurrentModificationException if the list is changed during the loop
     */
    public function getIterator(): \Traversable
    {
        $expectedModCount = $this->modCount;
        $current = $this->head;

        while ($current !== null) {
            if ($expectedModCount !== $this->modCount) {
                throw new ConcurrentModificationException(ErrorMessages::LINKEDLIST_CHANGED_DURING_ITERATION);
            }
            $next = $current->getNext();
            yield $current->getValue();
            if ($expectedModCount !== $this->modCount) {
                throw new ConcurrentModificationException(ErrorMessages::LINKEDLIST_CHANGED_DURING_ITERATION);
            }
            $current = $next;
        }
    }
    /**
     * Creates an empty list.
     */
    public static function empty(): self
    {
        return new self();
    }

    // methods of creation
    /**
     * Builds a new list from the values of the given nodes, in array order.
     *
     * Only the values are copied, into new nodes: links the given nodes already
     * have are ignored, the given nodes are never changed, the keys don't
     * matter and the same node may appear more than once. An empty array
     * gives an empty list.
     *
     * @param array<mixed> $nodes each must be a SingleLinkedListNode
     * @throws InvalidArgumentException LINKEDLIST_INVALID_NODE if an element is not a SingleLinkedListNode
     */
    public static function fromNodes(array $nodes): self
    {
        if ($nodes === []) {
            return self::empty();
        }
        foreach ($nodes as $node) {
            if (!$node instanceof SingleLinkedListNode) {
                throw new InvalidArgumentException(
                    sprintf(ErrorMessages::LINKEDLIST_INVALID_NODE, SingleLinkedListNode::class)
                );
            }
        }

        $clonedNodes = [];
        foreach ($nodes as $node) {
            $clonedNodes[] = new SingleLinkedListNode(
                $node->getValue()
            );
        }
        for ($i = 0; $i < count($nodes) - 1; $i++) {
            $clonedNodes[$i]->setNext($clonedNodes[$i + 1]);
        }
        $head = $clonedNodes[0];

        return new self($head, count($clonedNodes));
    }
    /**
     * Builds a new list from the values of $values, in order.
     *
     * @param array<mixed> $values must be a list (keys 0, 1, 2, …)
     * @throws InvalidArgumentException LINKEDLIST_VALUES_NOT_A_LIST if $values is not a
     *                                  list (its keys are not exactly 0, 1, 2, …)
     */
    public static function of(array $values): self
    {
        if (!array_is_list($values)) {
            throw new InvalidArgumentException(ErrorMessages::LINKEDLIST_VALUES_NOT_A_LIST);
        }

        if (empty($values)) {
            return self::empty();
        }
        $head = new SingleLinkedListNode($values[0]);

        $current = $head;
        for ($i = 1; $i < count($values); $i++) {
            $next = new SingleLinkedListNode($values[$i]);

            $current->setNext($next);
            $current = $next;
        }



        return new self($head, count($values));
    }
    /**
     * Builds a new list from any iterable (array, generator, iterator, another
     * list), read once, in order. An array must be a list; the keys of other
     * iterables are ignored.
     *
     * @param iterable<mixed> $values
     * @throws InvalidArgumentException LINKEDLIST_VALUES_NOT_A_LIST if $values is an
     *                                  array that is not a list
     */
    public static function fromIterable(iterable $values): self
    {
        if (is_array($values) && !array_is_list($values)) {
            throw new InvalidArgumentException(ErrorMessages::LINKEDLIST_VALUES_NOT_A_LIST);
        }

        $head = null;
        $current = null;
        $length = 0;

        foreach ($values as $value) {
            $node = new SingleLinkedListNode($value);

            if ($head === null) {
                $head = $node;
                $current = $node;
            } else {
                $current->setNext($node);
                $current = $node;
            }

            $length++;
        }

        return new self($head, $length);
    }
    // methods of insertions    
    /**
     * Inserts $value immediately before the first occurrence of $target
     * (compared with ===, NAN matching NAN). Changes this list. O(n).
     *
     * @throws InvalidArgumentException LINKEDLIST_IS_EMPTY if the list is empty,
     *                                  NO_NODE_WITH_THIS_VALUE if $target is not in the list
     */
    public function insertBefore(mixed $target, mixed $value): self
    {
        $index = $this->indexOf($target);
        if ($index === -1) {
            throw new InvalidArgumentException(ErrorMessages::NO_NODE_WITH_THIS_VALUE);
        }
        return $this->insert($value, $index);
    }
    /**
     * Inserts $value immediately after the first occurrence of $target
     * (compared with ===, NAN matching NAN). Changes this list. O(n).
     *
     * @throws InvalidArgumentException LINKEDLIST_IS_EMPTY if the list is empty,
     *                                  NO_NODE_WITH_THIS_VALUE if $target is not in the list
     */
    public function insertAfter(mixed $target, mixed $value): self
    {
        $index = $this->indexOf($target);
        if ($index === -1) {
            throw new InvalidArgumentException(ErrorMessages::NO_NODE_WITH_THIS_VALUE);
        }
        return $this->insert($value, $index + 1);
    }

    /**
     * Adds $value before the head. Changes this list. O(1).
     */
    public function prepend(mixed $value): self
    {
        $this->head = new SingleLinkedListNode($value, $this->head);
        $this->length++;
        $this->modCount++;

        return $this;
    }
    /**
     * Adds $value after the tail. Changes this list. O(n): walks to the tail.
     */
    public function append(mixed $value): self
    {
        $newNode = new SingleLinkedListNode($value);

        if ($this->head === null) {
            $this->head = $newNode;
        } else {
            $current = $this->head;
            while ($current->getNext() !== null) {
                $current = $current->getNext();
            }
            $current->setNext($newNode);
        }
        $this->length++;
        $this->modCount++;

        return $this;
    }
    /**
     * Inserts $value at $index, from 0 to getLength(): 0 prepends and
     * getLength() appends (on an empty list only 0 is valid). Changes this
     * list. O(n).
     *
     * @throws InvalidArgumentException INDEX_OUT_OF_BOUND if $index < 0 or $index > getLength()
     */
    public function insert(mixed $value, int $index): self
    {
        if ($index < 0 || $index > $this->length) {
            throw new InvalidArgumentException(ErrorMessages::INDEX_OUT_OF_BOUND);
        }
        if ($index === 0) {
            return $this->prepend($value);
        }

        // find node BEFORE target position
        $previousNode = $this->head;
        for ($i = 0; $i < $index - 1; $i++) {
            $previousNode = $previousNode->getNext();
        }

        $previousNode->setNext(new SingleLinkedListNode($value, $previousNode->getNext()));
        $this->length++;
        $this->modCount++;

        return $this;
    }
    // methods of removal
    /**
     * Removes the first occurrence of $value (compared with ===, NAN matching NAN). Changes this
     * list. O(n).
     *
     * @throws InvalidArgumentException LINKEDLIST_IS_EMPTY if the list is empty,
     *                                  NO_NODE_WITH_THIS_VALUE if $value is not in the list
     */
    public function removeByValue(mixed $value): self
    {
        if ($this->head === null) {
            throw new InvalidArgumentException(ErrorMessages::LINKEDLIST_IS_EMPTY);
        }
        if (GeneralArrayAlgorithms::equals($this->head->getValue(), $value)) {
            return $this->removeHead();
        }

        $current = $this->head;
        while ($current->getNext() !== null) {
            $nodeToRemove = $current->getNext();
            if (GeneralArrayAlgorithms::equals($nodeToRemove->getValue(), $value)) {
                $current->setNext($nodeToRemove->getNext());
                $nodeToRemove->setNext(null);
                $this->length--;
                $this->modCount++;

                return $this;
            }
            $current = $nodeToRemove;
        }

        throw new InvalidArgumentException(ErrorMessages::NO_NODE_WITH_THIS_VALUE);
    }
    /**
     * Removes every value. The removed nodes are unlinked one by one. Changes
     * this list. O(n). On an empty list it does nothing (no exception, not
     * counted as a change).
     *
     * @return $this the same list, now empty
     */
    public function clear(): self
    {
        if ($this->head === null) {
            return $this;
        }
        self::cleanupNodes($this->head);
        $this->head = null;
        $this->length = 0;
        $this->modCount++;

        return $this;
    }
    /**
     * Removes every value except the first. The removed nodes are
     * unlinked one by one. Changes this list. O(n).
     * On an empty list it does nothing (no exception, not counted as a change).
     *
     * @return $this the same list, with at most its first value
     */
    public function clearAndKeepHead(): self
    {
        if ($this->head === null) {
            return $this;
        }
        $firstNode = $this->head->getNext();
        $this->head->setNext(null);
        self::cleanupNodes($firstNode);
        $this->length = 1;
        $this->modCount++;

        return $this;
    }

    /**
     * Sets `next` to null on every node from $nodeStart on, one
     * node at a time. Does nothing for null.
     */
    private function cleanupNodes(?SingleLinkedListNode $nodeStart): void
    {
        if ($nodeStart == null) {
            return;
        }
        $current = $nodeStart;
        while ($current !== null) {
            $nextNode = $current->getNext();
            $current->setNext(null);
            $current = $nextNode;
        }
    }
    /**
     * Unlinks the nodes one by one when the list is freed, so PHP never has
     * to free a long chain of nodes recursively.
     */
    public function __destruct()
    {
        self::cleanupNodes($this->head);
    }
    // index start from 0
    /**
     * Removes the value at $index, from 0 to getLength() - 1. Changes this
     * list. O(n).
     *
     * @throws InvalidArgumentException INDEX_OUT_OF_BOUND if $index is out of range
     *                                  (also on an empty list)
     */
    public function removeAt(int $index): self
    {
        if ($index < 0 || $index >= $this->length) {
            throw new InvalidArgumentException(ErrorMessages::INDEX_OUT_OF_BOUND);
        }
        if ($index === 0) {
            return $this->removeHead();
        }

        $previousNode = $this->head;
        for ($i = 0; $i < $index - 1; $i++) {
            $previousNode = $previousNode->getNext();
        }

        $nodeToRemove = $previousNode->getNext();
        $previousNode->setNext($nodeToRemove->getNext());
        $nodeToRemove->setNext(null);
        $this->length--;
        $this->modCount++;

        return $this;
    }
    /**
     * Removes the first value. Changes this list. O(1).
     *
     * @throws InvalidArgumentException LINKEDLIST_IS_EMPTY if the list is empty
     */
    public function removeHead(): self
    {
        if ($this->head === null) {
            throw new InvalidArgumentException(ErrorMessages::LINKEDLIST_IS_EMPTY);
        }
        $oldHead = $this->head;
        $this->head = $oldHead->getNext();
        $oldHead->setNext(null);
        $this->length--;
        $this->modCount++;

        return $this;
    }
    /**
     * Removes the last value. Changes this list. O(n): walks to the node before the tail.
     *
     * @throws InvalidArgumentException LINKEDLIST_IS_EMPTY if the list is empty
     */
    public function removeTail(): self
    {
        if ($this->head === null) {
            throw new InvalidArgumentException(ErrorMessages::LINKEDLIST_IS_EMPTY);
        }
        if ($this->head->getNext() === null) {
            $this->head = null;
            $this->length = 0;
            $this->modCount++;

            return $this;
        }

        $current = $this->head;
        while ($current->getNext()->getNext() !== null) {
            $current = $current->getNext();
        }
        $current->setNext(null);
        $this->length--;
        $this->modCount++;

        return $this;
    }

    // access


    /**
     * Returns the value at $index, from 0 to getLength() - 1 (not the node; null
     * if null was stored). O(n).
     *
     * @throws InvalidArgumentException LINKEDLIST_IS_EMPTY if the list is empty,
     *                                  INDEX_OUT_OF_BOUND if $index is out of range
     */
    public function get(int $index): mixed
    {
        if ($this->head === null) {
            throw new InvalidArgumentException(ErrorMessages::LINKEDLIST_IS_EMPTY);
        }

        if ($index < 0 || $index >= $this->length) {
            throw new InvalidArgumentException(ErrorMessages::INDEX_OUT_OF_BOUND);
        }


        $current = $this->head;
        for ($i = 0; $i < $index; $i++) {
            $current = $current->getNext();
        }

        return $current->getValue();
    }
    /**
     * Returns the last value (not the node). O(n): walks to the tail.
     *
     * @throws InvalidArgumentException LINKEDLIST_IS_EMPTY if the list is empty
     */
    public function getTail(): mixed
    {
        if ($this->head === null) {
            throw new InvalidArgumentException(ErrorMessages::LINKEDLIST_IS_EMPTY);
        }
        $current = $this->head;
        while ($current->getNext() !== null) {
            $current = $current->getNext();
        }
        return $current->getValue();
    }
    /**
     * True when the list holds $value (compared with ===, NAN matching NAN); false otherwise,
     * also on an empty list. Never throws. O(n).
     */
    public function contains(mixed $value): bool
    {
        if ($this->head === null) {
            return false;
        }
        $current = $this->head;
        while ($current !== null) {
            if (GeneralArrayAlgorithms::equals($current->getValue(), $value)) {
                return true;
            }
            $current = $current->getNext();
        }
        return false;
    }
    /**
     * Returns the index (0-based) of the first occurrence of $value (compared
     * with ===, NAN matching NAN), or -1 if $value is not in the list. O(n).
     *
     * @return int the index, or -1 when not found
     * @throws InvalidArgumentException LINKEDLIST_IS_EMPTY if the list is empty
     */
    public function indexOf(mixed $value): int
    {
        if ($this->head === null) {
            throw new InvalidArgumentException(ErrorMessages::LINKEDLIST_IS_EMPTY);
        }

        $current = $this->head;
        $currentIndex = 0;
        while ($current !== null) {
            if (GeneralArrayAlgorithms::equals($current->getValue(), $value)) {
                return $currentIndex;
            }
            $current = $current->getNext();
            $currentIndex++;
        }

        //throw new InvalidArgumentException(ErrorMessages::NO_NODE_WITH_THIS_VALUE);
        return -1;
    }
    // Transformations
    // two pointer solution
    /**
     * Reverses the order of the values in place (two pointers). Changes this list. O(n).
     * On an empty list it does nothing (no exception, not counted as a change).
     *
     * @return $this the same list, reversed
     */
    public function reverse(): self
    {
        if ($this->head === null) {
            return $this;
        }

        $current = $this->head;
        $previous = null;
        while ($current !== null) {
            $next = $current->getNext();
            $current->setNext($previous);
            $previous = $current;
            $current = $next;
        }
        $this->head = $previous;
        $this->modCount++;

        return $this;
    }
    /**
     * Returns the values (not the nodes), head to tail, as a new array:
     * changing the array doesn't change the list. An empty list gives [].
     *
     * @return list<mixed>
     */
    public function toArray(): array
    {
        if (is_null($this->head)) {
            return [];
        }
        $current = $this->head;

        $nodesArray = [];
        while ($current !== null) {
            $nodesArray[] = $current->getValue();
            $current = $current->getNext();
        }
        return $nodesArray;
    }

    // Functional methodes
    /**
     * Returns a new list with $fn($value) for every value, head to tail. This
     * list is not changed; an empty list gives an empty list.
     *
     * @param callable(mixed): mixed $fn
     * @throws \Zack\PhpDsAlgo\Exception\ConcurrentModificationException if $fn changes this list
     *         (thrown right after that call; the change is kept)
     */
    public function map(callable $fn): self
    {
        if ($this->head === null) {
            return self::empty();
        }

        $values = [];

        $current = $this->head;
        $expectedModCount = $this->modCount;

        while ($current !== null) {
            $values[] = $fn($current->getValue());
            if ($expectedModCount !== $this->modCount) {
                throw new ConcurrentModificationException(ErrorMessages::LINKEDLIST_CHANGED_DURING_ITERATION);
            }
            $current = $current->getNext();
        }

        return self::of($values);
    }
    /**
     * Returns a new list with the values for which $fn($value) is truthy, in
     * order. This list is not changed; an empty list gives an empty list.
     *
     * @param callable(mixed): mixed $fn
     * @throws \Zack\PhpDsAlgo\Exception\ConcurrentModificationException if $fn changes this list
     *         (thrown right after that call; the change is kept)
     */
    public function filter(callable $fn): self
    {
        if ($this->head === null) {
            return self::empty();
        }

        $values = [];

        $current = $this->head;
        $expectedModCount = $this->modCount;

        while ($current !== null) {
            $value = $current->getValue();

            if ($fn($value)) {
                $values[] = $value;
            }
            if ($expectedModCount !== $this->modCount) {
                throw new ConcurrentModificationException(ErrorMessages::LINKEDLIST_CHANGED_DURING_ITERATION);
            }
            $current = $current->getNext();
        }

        return self::of($values);
    }
    /**
     * Folds the values head to tail: $carry = $fn($carry, $value), starting
     * from $initial. Returns $initial for an empty list.
     *
     * @param callable(mixed, mixed): mixed $fn called as $fn($carry, $value)
     * @throws \Zack\PhpDsAlgo\Exception\ConcurrentModificationException if $fn changes this list
     *         (thrown right after that call; the change is kept)
     */
    public function reduce(callable $fn, mixed $initial = null): mixed
    {
        $carry = $initial;

        $current = $this->head;
        $expectedModCount = $this->modCount;

        while ($current !== null) {
            $carry = $fn($carry, $current->getValue());
            if ($expectedModCount !== $this->modCount) {
                throw new ConcurrentModificationException(ErrorMessages::LINKEDLIST_CHANGED_DURING_ITERATION);
            }
            $current = $current->getNext();
        }

        return $carry;
    }
    /**
     * `clone $list` makes an independent copy: new nodes holding the same
     * values (objects stored in the list are shared, not cloned). Changing one
     * list never changes the other. The copy starts with no recorded changes,
     * so it can be cloned and changed even inside a foreach over the original.
     * O(n²) for now: the copy is built with append(), which walks to the tail.
     */
    public function __clone()
    {
        $current = $this->head;
        $this->head = null;
        $this->length = 0;
        while ($current !== null) {
            $this->append($current->getValue());
            $current = $current->getNext();
        }
        // A copy is a new list: the append() calls above must not count as changes.
        $this->modCount = 0;
    }
    /**
     * True when $other holds the same values in the same order, compared with
     * === (NAN matches NAN). $other can be any ILinkedList, also of another list type; the same
     * instance is always equal to itself. Neither list is changed. O(n).
     *
     * Compare lists with this method, not with == (PHP's operators compare the
     * nodes and can fail with a fatal Error). Equality across list types is
     * part of the contract (see ILinkedList::equals()); to also require the
     * same type, use `$a::class === $b::class && $a->equals($b)`.
     */
    public function equals(ILinkedList $other): bool
    {
        if ($this === $other) {
            return true;
        }
        if ($this->length !== $other->getLength()) {
            return false;
        }
        $mine = $this->toArray();
        foreach ($other->toArray() as $i => $value) {
            if (!GeneralArrayAlgorithms::equals($mine[$i], $value)) {
                return false;
            }
        }
        return true;
    }
    /**
     * True when the list holds no values (getLength() === 0). O(1).
     */
    public function isEmpty(): bool
    {
        return $this->getLength() === 0;
    }
}
