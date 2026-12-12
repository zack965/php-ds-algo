<?php

declare(strict_types=1);

namespace Zack\PhpDsAlgo\DataStructure\LinkedList\Single;

use InvalidArgumentException;
use IteratorAggregate;
use Zack\PhpDsAlgo\Constants\ErrorMessages;
use Zack\PhpDsAlgo\Contracts\ILinkedList;
use Zack\PhpDsAlgo\Exception\ConcurrentModificationException;

/**
 * A mutable, circular singly-linked list: like {@see SingleLinkedList},
 * but the tail's `next` points back to the head instead of to `null`, so
 * the chain has no natural end.
 *
 * `private` constructor reachable only through the static factories below.
 * Insert, remove, clear and reverse methods change this list in place and
 * return $this, so calls can be chained; map() and filter() return a new
 * list. The list keeps a `tail` reference, so prepend(), append() and
 * removeHead() are O(1). The one added invariant every operation must
 * preserve is circularity: for a non-empty list, the tail node's `next`
 * must always be the head node again (so `getTail()` and `get(0)` are the
 * last and first values of one closed loop). Because
 * there's no `null` terminator to stop at, traversals here are always
 * bounded by the tracked `$length` (see {@see getIterator()}) instead of a
 * `while ($current !== null)` loop.
 */
class CircularLinkedList implements IteratorAggregate, ILinkedList
{
    private int $modCount = 0;
    private ?SingleLinkedListNode $head = null;
    private ?SingleLinkedListNode $tail = null;
    private int $length = 0;
    // Constructor
    /**
     * Only reachable via the static factories ({@see empty()}, {@see of()},
     * {@see fromNodes()}, {@see fromIterable()}) — never `new self()`
     * directly from outside the class.
     */
    private function __construct(
        ?SingleLinkedListNode $head = null,
        ?SingleLinkedListNode $tail = null,
        ?int $length = 0
    ) {
        $this->head = $head;
        $this->tail = $tail;
        $this->length = $length;
    }

    // Getters and Setters
    /**
     * Returns the number of nodes in the list.
     */
    public function getLength(): int
    {
        return $this->length;
    }

    /**
     * Alias of {@see fromNodes()}.
     */
    public static function ofObjects(array $nodes): self
    {
        return self::fromNodes($nodes);
    }


    /**
     * Iterates over the list's nodes, head to tail, in order.
     *
     * Bounded by `$length` rather than a `null`-next check — a circular
     * list's tail never points to `null`, so a naive `while ($current !==
     * null)` loop here would never terminate.
     *
     * @return \Traversable<int, SingleLinkedListNode>
     */
    public function getIterator(): \Traversable
    {
        $expectedModCount = $this->modCount;

        $current = $this->head;

        for ($i = 0; $i < $this->length; $i++) {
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
    /**
     * Creates an empty list.
     */
    public static function empty(): self
    {
        return new self();
    }

    // methods of creation
    /**
     * Builds a new list from an array of {@see SingleLinkedListNode}
     * instances, deep-copying each node's value and linking the copies into
     * a circular chain (the tail's `next` is set back to the new head).
     *
     * @throws InvalidArgumentException if any element is not a
     *                                   {@see SingleLinkedListNode}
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
        for ($i = 0; $i < count($clonedNodes) - 1; $i++) {
            $clonedNodes[$i]->setNext($clonedNodes[$i + 1]);
        }
        $head = $clonedNodes[0];
        $tail = $clonedNodes[count($clonedNodes) - 1];
        $tail->setNext($head);
        return new self($head, $tail, count($clonedNodes));
    }
    /**
     * Builds a new list from a plain array of values, linking them into a
     * circular chain (the tail's `next` is set back to the new head).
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
        $tail = $current;
        $tail->setNext($head);
        return new self($head, $tail, count($values));
    }
    /**
     * Builds a new list from any iterable of values (consumed fully,
     * including generators), linking them into a circular chain.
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
        if ($head !== null && $current !== null) {
            $current->setNext($head);
        }
        return new self($head, $current, $length);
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
        $newHead = new SingleLinkedListNode($value);

        if ($this->head === null) {
            $newHead->setNext($newHead);
            $this->tail = $newHead;
        } else {
            $newHead->setNext($this->head);
            $this->tail->setNext($newHead);
        }
        $this->head = $newHead;
        $this->length++;
        $this->modCount++;

        return $this;
    }
    /**
     * Adds $value after the current tail. Changes this list. O(1).
     */
    public function append(mixed $value): self
    {
        $newNode = new SingleLinkedListNode($value);

        if ($this->head === null) {
            $newNode->setNext($newNode);
            $this->head = $newNode;
        } else {
            $newNode->setNext($this->head);
            $this->tail->setNext($newNode);
        }
        $this->tail = $newNode;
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
        if ($index === $this->length) {
            return $this->append($value);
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
     * @throws InvalidArgumentException if the list is empty, or if no node
     *                                   holds $value
     */
    public function removeByValue(mixed $value): self
    {
        if ($this->head === null) {
            throw new InvalidArgumentException(ErrorMessages::LINKEDLIST_IS_EMPTY);
        }
        if ($this->head->getValue() === $value) {
            return $this->removeHead();
        }

        $previousNode = $this->head;
        for ($i = 1; $i < $this->length; $i++) {
            $nodeToRemove = $previousNode->getNext();
            if ($nodeToRemove->getValue() === $value) {
                $this->unlinkAfter($previousNode);

                return $this;
            }
            $previousNode = $nodeToRemove;
        }

        throw new InvalidArgumentException(ErrorMessages::NO_NODE_WITH_THIS_VALUE);
    }

    /**
     * Removes the node after $previousNode (never the head), keeping the
     * list circular and the tail up to date.
     */
    private function unlinkAfter(SingleLinkedListNode $previousNode): void
    {
        $nodeToRemove = $previousNode->getNext();
        $previousNode->setNext($nodeToRemove->getNext());
        $nodeToRemove->setNext(null);

        if ($nodeToRemove === $this->tail) {
            $this->tail = $previousNode;
        }
        $this->length--;
        $this->modCount++;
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
        // Break the circle so the nodes are not left pointing at each other.
        self::cleanupNodes($this->head);

        $this->tail->setNext(null);
        $this->head = null;
        $this->tail = null;
        $this->length = 0;
        $this->modCount++;

        return $this;
    }
    /**
     * Removes every node except the head, which then points to itself.
     * Changes this list.
     *
     * @throws InvalidArgumentException if the list is empty
     */
    public function clearAndKeepHead(): self
    {
        if ($this->head === null) {
            throw new InvalidArgumentException(ErrorMessages::LINKEDLIST_IS_EMPTY);
        }
        $firstNode = $this->head->getNext();
        // how to call cleanupNodes
        $this->tail->setNext(null);
        $this->head->setNext($this->head);
        if ($firstNode !== $this->head) {
            self::cleanupNodes($firstNode);
        }
        $this->tail = $this->head;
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
        $this->unlinkAfter($previousNode);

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
        if ($this->length === 1) {
            return $this->clear();
        }

        $oldHead = $this->head;
        $this->head = $oldHead->getNext();
        $this->tail->setNext($this->head);
        $oldHead->setNext(null);
        $this->length--;
        $this->modCount++;

        return $this;
    }
    /**
     * Removes the tail. Changes this list. O(n): the node before the tail has
     * to be found by walking from the head.
     *
     * @throws InvalidArgumentException if the list is empty
     */
    public function removeTail(): self
    {
        if ($this->head === null) {
            throw new InvalidArgumentException(ErrorMessages::LINKEDLIST_IS_EMPTY);
        }
        if ($this->length === 1) {
            return $this->clear();
        }

        $previousNode = $this->head;
        while ($previousNode->getNext() !== $this->tail) {
            $previousNode = $previousNode->getNext();
        }
        $this->unlinkAfter($previousNode);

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
    /**
     * Returns the tail node (whose `next` points back to the head).
     *
     * @throws InvalidArgumentException if the list is empty
     */
    public function getTail(): mixed
    {
        if ($this->tail === null) {
            throw new InvalidArgumentException(
                ErrorMessages::LINKEDLIST_IS_EMPTY
            );
        }
        return $this->tail->getValue();
    }
    /**
     * Returns the first node holding $value.
     *
     * @throws InvalidArgumentException if the list is empty, or if no node
     *                                   holds $value
     */
    public function contains(mixed $value): bool
    {
        if ($this->head === null) {
            return false;
        }
        $current = $this->head;
        for ($i = 0; $i < $this->length; $i++) {
            if ($current->getValue() === $value) {
                return true;
            }

            $current = $current->getNext();
        }
        return false;
    }
    /**
     * Returns the index (0-based) of the first node holding $value.
     *
     * @throws InvalidArgumentException if the list is empty, or if no node
     *                                   holds $value
     */
    public function indexOf(mixed $value): int
    {
        if ($this->head === null) {
            throw new InvalidArgumentException(ErrorMessages::LINKEDLIST_IS_EMPTY);
        }

        $current = $this->head;
        for ($currentIndex = 0; $currentIndex < $this->length; $currentIndex++) {
            if ($current->getValue() === $value) {
                return $currentIndex;
            }
            $current = $current->getNext();
        }

        throw new InvalidArgumentException(ErrorMessages::NO_NODE_WITH_THIS_VALUE);
    }
    // Transformations
    // two pointer solution
    /**
     * Reverses the list in place. The old head becomes the tail and still
     * points to the new head. Changes this list.
     *
     * @throws InvalidArgumentException if the list is empty
     */
    public function reverse(): self
    {
        if ($this->head === null) {
            throw new InvalidArgumentException(
                ErrorMessages::LINKEDLIST_IS_EMPTY
            );
        }

        $current = $this->head;
        $previous = $this->tail;
        for ($i = 0; $i < $this->length; $i++) {
            $next = $current->getNext();
            $current->setNext($previous);
            $previous = $current;
            $current = $next;
        }

        [$this->head, $this->tail] = [$this->tail, $this->head];
        $this->modCount++;

        return $this;
    }
    /**
     * Returns the list's nodes, head to tail, as a plain array.
     *
     * @return list<SingleLinkedListNode>
     */
    public function toArray(): array
    {
        if (is_null($this->head)) {
            return [];
        }
        $current = $this->head;

        $nodesArray = [];
        for ($i = 0; $i < $this->length; $i++) {
            $nodesArray[] = $current->getValue();
            $current = $current->getNext();
        }
        return $nodesArray;
    }

    // Functional methodes
    /**
     * Returns a new list with $fn applied to every value, head to tail.
     */
    public function map(callable $fn): self
    {
        if ($this->head === null) {
            return self::empty();
        }

        $values = [];

        $current = $this->head;
        $expectedModCount = $this->modCount;

        for ($i = 0; $i < $this->length; $i++) {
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
    /**
     * Returns a new list containing only the values for which $fn returns
     * a truthy result.
     */
    public function filter(callable $fn): self
    {
        if ($this->head === null) {
            return self::empty();
        }

        $values = [];

        $current = $this->head;
        $expectedModCount = $this->modCount;

        for ($i = 0; $i < $this->length; $i++) {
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
    /**
     * Reduces the list's values, head to tail, to a single value via $fn,
     * starting from $initial.
     */
    public function reduce(callable $fn, mixed $initial = null): mixed
    {
        $carry = $initial;

        $current = $this->head;
        $expectedModCount = $this->modCount;

        for ($i = 0; $i < $this->length; $i++) {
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
        $originalHead = $this->head;

        if ($originalHead === null) {
            return;
        }
        $current = $originalHead;
        $this->head = null;
        $this->tail = null;
        $this->length = 0;
        do {
            $this->append($current->getValue());
            $current = $current->getNext();
        } while ($current !== $originalHead);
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
