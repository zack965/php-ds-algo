<?php


namespace Zack\PhpDsAlgo\DataStructure\LinkedList\Doubly;

use InvalidArgumentException;
use IteratorAggregate;
use Zack\PhpDsAlgo\Constants\ErrorMessages;
use Zack\PhpDsAlgo\Contracts\ILinkedList;
use Zack\PhpDsAlgo\Exception\ConcurrentModificationException;

/**
 * A mutable doubly linked list: every node links to the next and the
 * previous node.
 *
 * Build one with a static factory (empty(), of(), fromIterable(), fromNodes()).
 * Insert, remove, clear and reverse methods change this list in place and
 * return $this, so calls can be chained. map() and filter() return a new list
 * and leave this one unchanged.
 */
class DoublyLinkedList implements IteratorAggregate, ILinkedList
{
    private int $modCount = 0;
    private ?DoublyLinkedListNode $head = null;
    private int $length = 0;
    private function __construct(?DoublyLinkedListNode $head = null, ?int $length = 0)
    {
        $this->head = $head;
        $this->length = $length;
    }
    public function getLength(): int
    {
        return $this->length;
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
    /**
     * ofObjects
     *
     * @param  DoublyLinkedListNode[] $nodes
     * @return self
     */
    public static function ofObjects(array $nodes): self
    {
        return self::fromNodes($nodes);
    }

    /**
     * fromNodes
     *
     * @param  DoublyLinkedListNode[] $nodes
     * @return self
     */
    public static function fromNodes(array $nodes): self
    {
        if ($nodes === []) {
            return self::empty();
        }
        foreach ($nodes as $node) {
            if (!$node instanceof DoublyLinkedListNode) {
                throw new InvalidArgumentException(
                    sprintf(ErrorMessages::LINKEDLIST_INVALID_NODE, DoublyLinkedListNode::class)
                );
            }
        }
        $clonedNodes = [];
        foreach ($nodes as $node) {
            $clonedNodes[] = new DoublyLinkedListNode(
                $node->getValue()
            );
        }
        for ($i = 0; $i < count($nodes) - 1; $i++) {
            $clonedNodes[$i]->setNext($clonedNodes[$i + 1]);
            $clonedNodes[$i + 1]->setPrevious($clonedNodes[$i]);
        }
        $head = $clonedNodes[0];

        return new self($head, count($clonedNodes));
    }

    /**
     * of
     *
     * @param  mixed $values
     * @return self
     */
    public static function of(array $values): self
    {
        if (!array_is_list($values)) {
            throw new InvalidArgumentException(ErrorMessages::LINKEDLIST_VALUES_NOT_A_LIST);
        }
        if (empty($values)) {
            return self::empty();
        }
        $head = new DoublyLinkedListNode($values[0]);

        $current = $head;
        for ($i = 1; $i < count($values); $i++) {
            $next = new DoublyLinkedListNode($values[$i]);

            $current->setNext($next);
            $next->setPrevious($current);

            $current = $next;
        }



        return new self($head, count($values));
    }
    /**
     * fromIterable
     *
     * @param  mixed $values
     * @return self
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

            $node = new DoublyLinkedListNode($value);

            if ($head === null) {
                $head = $node;
                $current = $node;
            } else {
                $current->setNext($node);
                $node->setPrevious($current);

                $current = $node;
            }

            $length++;
        }

        return new self($head, $length);
    }


    /**
     * Adds $value before the current head. Changes this list. O(1).
     */
    public function prepend(mixed $value): self
    {
        $newHead = new DoublyLinkedListNode($value, $this->head);
        if ($this->head !== null) {
            $this->head->setPrevious($newHead);
        }
        $this->head = $newHead;
        $this->length++;
        $this->modCount++;
        return $this;
    }
    /**
     * Adds $value after the current tail. Changes this list. O(n).
     */
    public function append(mixed $value): self
    {
        $newNode = new DoublyLinkedListNode($value);

        if ($this->head === null) {
            $this->head = $newNode;
        } else {
            $tail = $this->head;
            while ($tail->getNext() !== null) {
                $tail = $tail->getNext();
            }
            $tail->setNext($newNode);
            $newNode->setPrevious($tail);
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

        $next = $previousNode->getNext();
        $newNode = new DoublyLinkedListNode($value, $next, $previousNode);
        $previousNode->setNext($newNode);
        if ($next !== null) {
            $next->setPrevious($newNode);
        }
        $this->length++;
        $this->modCount++;
        return $this;
    }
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
     * Removes the first node holding $value. Changes this list.
     *
     * @throws InvalidArgumentException if the list is empty or no node holds $value
     */
    public function removeByValue(mixed $value): self
    {
        if ($this->head === null) {
            throw new InvalidArgumentException(ErrorMessages::LINKEDLIST_IS_EMPTY);
        }

        for ($current = $this->head; $current !== null; $current = $current->getNext()) {
            if ($current->getValue() === $value) {
                $this->unlink($current);
                $this->modCount++;
                return $this;
            }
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
        if ($firstNode !== null) {
            $firstNode->setPrevious(null);
            self::cleanupNodes($firstNode);
        }

        $this->length = 1;
        $this->modCount++;
        return $this;
    }

    private function cleanupNodes(?DoublyLinkedListNode $nodeStart): void
    {
        if ($nodeStart == null) {
            return;
        }
        $current = $nodeStart;
        while ($current !== null) {
            $nextNode = $current->getNext();
            $current->setNext(null);
            $current->setPrevious(null);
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

        $nodeToRemove = $this->head;
        for ($i = 0; $i < $index; $i++) {
            $nodeToRemove = $nodeToRemove->getNext();
        }
        $this->unlink($nodeToRemove);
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
        $this->unlink($this->head);
        $this->modCount++;
        return $this;
    }

    /**
     * Takes $node out of the chain, fixing both neighbours' links (and the
     * head when $node is the head), and detaches $node.
     */
    private function unlink(DoublyLinkedListNode $node): void
    {
        $previous = $node->getPrevious();
        $next = $node->getNext();

        if ($previous === null) {
            $this->head = $next;
        } else {
            $previous->setNext($next);
        }
        if ($next !== null) {
            $next->setPrevious($previous);
        }

        $node->setNext(null);
        $node->setPrevious(null);
        $this->length--;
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

        $tail = $this->head;
        while ($tail->getNext() !== null) {
            $tail = $tail->getNext();
        }
        $this->unlink($tail);
        $this->modCount++;
        return $this;
    }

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
     * Reverses the list in place by swapping each node's next and previous
     * links. Changes this list.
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
            $current->setPrevious($next);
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
