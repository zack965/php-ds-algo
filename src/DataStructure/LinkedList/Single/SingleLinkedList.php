<?php

declare(strict_types=1);

namespace Zack\PhpDsAlgo\DataStructure\LinkedList\Single;

use InvalidArgumentException;
use IteratorAggregate;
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
    private function __construct(?SingleLinkedListNode $head = null, ?int $length = 0)
    {
        $this->head = $head;
        $this->length = $length;
    }

    // Getters and Setters
    public function getLength(): int
    {
        return $this->length;
    }

    public static function ofObjects(array $nodes): self
    {
        return self::fromNodes($nodes);
    }


    public function getIterator(): \Traversable
    {
        $expectedModCount = $this->modCount;
        $current = $this->head;

        while ($current !== null) {
            if ($expectedModCount !== $this->modCount) {
                throw new ConcurrentModificationException(
                    'The list was structurally modified during iteration.'
                );
            }
            $next = $current->getNext();
            yield $current->getValue(); // or yield $current->getValue();
            $current = $next;
        }
    }
    public static function empty(): self
    {
        return new self();
    }

    // methods of creation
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
     * Insert $value immediately before the first node holding $target.
     *
     * @throws InvalidArgumentException if $target is not found
     */
    public function insertBefore(mixed $target, mixed $value): self
    {
        $index = $this->indexOf($target);
        return $this->insert($value, $index);
    }
    /**
     * Insert $value immediately after the first node holding $target.
     *
     * @throws InvalidArgumentException if $target is not found
     */
    public function insertAfter(mixed $target, mixed $value): self
    {
        $index = $this->indexOf($target);
        return $this->insert($value, $index + 1);
    }

    /**
     * Adds $value before the current head. Changes this list. O(1).
     */
    public function prepend(mixed $value): self
    {
        $this->head = new SingleLinkedListNode($value, $this->head);
        $this->length++;
        $this->modCount++;

        return $this;
    }
    /**
     * Adds $value after the current tail. Changes this list. O(n).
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
     * Inserts $value at $index (0-based; $index === getLength() appends).
     * Changes this list.
     *
     * @throws InvalidArgumentException if $index is out of bounds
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
     * Removes the first node holding $value. Changes this list.
     *
     * @throws InvalidArgumentException if the list is empty or no node holds $value
     */
    public function removeByValue(mixed $value): self
    {
        if ($this->head === null) {
            throw new InvalidArgumentException(ErrorMessages::LINKEDLIST_IS_EMPTY);
        }
        if ($this->head->getValue() === $value) {
            return $this->removeHead();
        }

        $current = $this->head;
        while ($current->getNext() !== null) {
            $nodeToRemove = $current->getNext();
            if ($nodeToRemove->getValue() === $value) {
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
     * Removes every node. Changes this list.
     *
     * @throws InvalidArgumentException if the list is already empty
     */
    public function clear(): self
    {
        if ($this->head === null) {
            throw new InvalidArgumentException(ErrorMessages::LINKEDLIST_IS_EMPTY);
        }
        self::cleanupNodes($this->head);
        $this->head = null;
        $this->length = 0;
        $this->modCount++;

        return $this;
    }
    /**
     * Removes every node except the head. Changes this list.
     *
     * @throws InvalidArgumentException if the list is empty
     */
    public function clearAndKeepHead(): self
    {
        if ($this->head === null) {
            throw new InvalidArgumentException(ErrorMessages::LINKEDLIST_IS_EMPTY);
        }
        $firstNode = $this->head->getNext();
        $this->head->setNext(null);
        self::cleanupNodes($firstNode);
        $this->length = 1;
        $this->modCount++;

        return $this;
    }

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
    public function __destruct()
    {
        self::cleanupNodes($this->head);
    }
    // index start from 0
    /**
     * Removes the node at $index (0-based). Changes this list.
     *
     * @throws InvalidArgumentException if $index is out of bounds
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
     * Removes the head. Changes this list. O(1).
     *
     * @throws InvalidArgumentException if the list is empty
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
     * Removes the tail. Changes this list. O(n).
     *
     * @throws InvalidArgumentException if the list is empty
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
     * Returns the value stored at $index (0-based), not the node.
     *
     * Before this change get() returned the node (SingleLinkedListNode /
     * DoublyLinkedListNode); callers that did `get($i)->getValue()` now call
     * `get($i)`. Returning the value keeps the list's links out of reach of
     * callers. O(n).
     *
     * @param int $index 0-based position, from 0 to getLength() - 1
     *
     * @return mixed The value at $index (can be null if null was stored).
     *
     * @throws InvalidArgumentException With ErrorMessages::INDEX_OUT_OF_BOUND if
     *                                  $index is out of range (also on an empty list)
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
    public function contains(mixed $value): bool
    {
        if ($this->head === null) {
            return false;
        }
        $current = $this->head;
        while ($current !== null) {
            if ($current->getValue() === $value) {
                return true;
            }
            $current = $current->getNext();
        }
        return false;
    }
    public function indexOf(mixed $value): int
    {
        if ($this->head === null) {
            throw new InvalidArgumentException(ErrorMessages::LINKEDLIST_IS_EMPTY);
        }

        $current = $this->head;
        $currentIndex = 0;
        while ($current !== null) {
            if ($current->getValue() === $value) {
                return $currentIndex;
            }
            $current = $current->getNext();
            $currentIndex++;
        }

        throw new InvalidArgumentException(ErrorMessages::NO_NODE_WITH_THIS_VALUE);
    }
    // Transformations
    // two pointer solution
    /**
     * Reverses the list in place (two pointers). Changes this list.
     *
     * @throws InvalidArgumentException if the list is empty
     */
    public function reverse(): self
    {
        if ($this->head === null) {
            throw new InvalidArgumentException(ErrorMessages::LINKEDLIST_IS_EMPTY);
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
                throw new ConcurrentModificationException(
                    'The list was structurally modified during iteration.'
                );
            }
            $current = $current->getNext();
        }

        return self::of($values);
    }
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
                throw new ConcurrentModificationException(
                    'The list was structurally modified during iteration.'
                );
            }
            $current = $current->getNext();
        }

        return self::of($values);
    }
    public function reduce(callable $fn, mixed $initial = null): mixed
    {
        $carry = $initial;

        $current = $this->head;
        $expectedModCount = $this->modCount;

        while ($current !== null) {
            $carry = $fn($carry, $current->getValue());
            if ($expectedModCount !== $this->modCount) {
                throw new ConcurrentModificationException(
                    'The list was structurally modified during iteration.'
                );
            }
            $current = $current->getNext();
        }

        return $carry;
    }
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
    public function equals(ILinkedList $other): bool
    {
        if ($this === $other) {
            return true;
        }
        if ($this->length !== $other->getLength()) {
            return false;
        }
        return $this->toArray() === $other->toArray();
    }
}
