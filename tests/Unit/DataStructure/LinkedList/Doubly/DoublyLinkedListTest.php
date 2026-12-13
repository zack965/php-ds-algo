<?php

namespace Tests\Unit\DataStructure\LinkedList\Doubly;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Zack\PhpDsAlgo\Constants\ErrorMessages;
use Zack\PhpDsAlgo\Exception\ConcurrentModificationException;
use Zack\PhpDsAlgo\DataStructure\LinkedList\Doubly\DoublyLinkedList;
use Zack\PhpDsAlgo\DataStructure\LinkedList\Doubly\DoublyLinkedListNode;

class DoublyLinkedListTest extends TestCase
{
    // --- Factories ---

    public function testEmptyCreatesEmptyList(): void
    {
        $list = DoublyLinkedList::empty();

        $this->assertSame(0, $list->getLength());
        $this->assertSame([], $list->toArray());
        $this->assertSame([], $list->toArray());
    }

    public function testOfCreatesListFromValues(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->assertSame(3, $list->getLength());
        $this->assertSame([1, 2, 3], $list->toArray());
    }

    public function testOfWithEmptyArrayReturnsEmptyList(): void
    {
        $list = DoublyLinkedList::of([]);

        $this->assertSame(0, $list->getLength());
        $this->assertSame([], $list->toArray());
    }

    /**
     * Arrays whose keys are not exactly 0, 1, 2, … in that order
     * (array_is_list() is false).
     *
     * @return array<string, array{array<mixed>}>
     */
    public static function nonListArrayProvider(): array
    {
        return [
            'single key not starting at 0' => [[5 => 'a']],
            'keys starting at 1'           => [[1 => 'a', 2 => 'b']],
            'gap in the keys'              => [[0 => 'a', 2 => 'b']],
            'keys out of order'            => [[1 => 'b', 0 => 'a']],
            'string keys'                  => [['first' => 'a', 'second' => 'b']],
            'mixed int and string keys'    => [[0 => 'a', 'k' => 'b']],
            'negative key'                 => [[-1 => 'a']],
        ];
    }

    /** @param array<mixed> $values */
    #[DataProvider('nonListArrayProvider')]
    public function testOfRejectsArrayThatIsNotAList(array $values): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_VALUES_NOT_A_LIST);

        DoublyLinkedList::of($values);
    }

    public function testOfAcceptsExplicitSequentialKeys(): void
    {
        $list = DoublyLinkedList::of([0 => 'a', 1 => 'b', 2 => 'c']);

        $this->assertSame(['a', 'b', 'c'], $list->toArray());
        $this->assertSame(3, $list->getLength());
    }

    public function testOfAcceptsNumericStringKeysThatPhpTurnsIntoAList(): void
    {
        // PHP casts '0' and '1' to the int keys 0 and 1, so this is a list.
        $list = DoublyLinkedList::of(['0' => 'a', '1' => 'b']);

        $this->assertSame(['a', 'b'], $list->toArray());
    }

    public function testOfAcceptsListAfterArrayValues(): void
    {
        $list = DoublyLinkedList::of(array_values([5 => 'a', 9 => 'b']));

        $this->assertSame(['a', 'b'], $list->toArray());
    }

    public function testOfKeepsNullValuesInAList(): void
    {
        $list = DoublyLinkedList::of([null, 1, null]);

        $this->assertSame([null, 1, null], $list->toArray());
        $this->assertSame(3, $list->getLength());
    }
    public function testOfLinksPreviousPointersBackward(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $head = $this->headNode($list);
        $second = $head->getNext();
        $third = $second->getNext();

        $this->assertNull($head->getPrevious());
        $this->assertSame($head, $second->getPrevious());
        $this->assertSame($second, $third->getPrevious());
    }
    public function testFromNodesLinksNodesTogether(): void
    {
        $nodes = [
            new DoublyLinkedListNode(1),
            new DoublyLinkedListNode(2),
            new DoublyLinkedListNode(3),
        ];

        $list = DoublyLinkedList::fromNodes($nodes);

        $this->assertSame(3, $list->getLength());
        $this->assertSame([1, 2, 3], $list->toArray());
    }

    public function testFromNodesLinksPreviousPointersBackward(): void
    {
        $nodes = [
            new DoublyLinkedListNode(1),
            new DoublyLinkedListNode(2),
            new DoublyLinkedListNode(3),
        ];

        $list = DoublyLinkedList::fromNodes($nodes);

        $head = $this->headNode($list);
        $second = $head->getNext();
        $third = $second->getNext();

        $this->assertNull($head->getPrevious());
        $this->assertSame($head, $second->getPrevious());
        $this->assertSame($second, $third->getPrevious());
    }

    public function testFromNodesWithEmptyArrayReturnsEmptyList(): void
    {
        $list = DoublyLinkedList::fromNodes([]);

        $this->assertSame(0, $list->getLength());
        $this->assertSame([], $list->toArray());
    }

    public function testFromNodesRejectsNonNodeElements(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf(ErrorMessages::LINKEDLIST_INVALID_NODE, DoublyLinkedListNode::class));

        DoublyLinkedList::fromNodes([new DoublyLinkedListNode(1), 'not-a-node']);
    }

    public function testOfObjectsIsAliasForFromNodes(): void
    {
        $nodes = [new DoublyLinkedListNode(1), new DoublyLinkedListNode(2)];

        $list = DoublyLinkedList::ofObjects($nodes);

        $this->assertSame([1, 2], $list->toArray());
    }

    public function testFromIterableBuildsListFromValues(): void
    {
        $list = DoublyLinkedList::fromIterable([1, 2, 3]);

        $this->assertSame(3, $list->getLength());
        $this->assertSame([1, 2, 3], $list->toArray());
    }

    public function testFromIterableWithEmptyIterableReturnsEmptyList(): void
    {
        $list = DoublyLinkedList::fromIterable([]);

        $this->assertSame(0, $list->getLength());
        $this->assertSame([], $list->toArray());
    }

    /** @param array<mixed> $values */
    #[DataProvider('nonListArrayProvider')]
    public function testFromIterableRejectsArrayThatIsNotAList(array $values): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_VALUES_NOT_A_LIST);

        DoublyLinkedList::fromIterable($values);
    }

    public function testFromIterableAcceptsArrayWithExplicitSequentialKeys(): void
    {
        $list = DoublyLinkedList::fromIterable([0 => 'a', 1 => 'b', 2 => 'c']);

        $this->assertSame(['a', 'b', 'c'], $list->toArray());
        $this->assertSame(3, $list->getLength());
    }

    public function testFromIterableKeepsNullValuesInAList(): void
    {
        $list = DoublyLinkedList::fromIterable([null, 1, null]);

        $this->assertSame([null, 1, null], $list->toArray());
        $this->assertSame(3, $list->getLength());
    }

    public function testFromIterableAcceptsListIterator(): void
    {
        $list = DoublyLinkedList::fromIterable(new \ArrayIterator([1, 2, 3]));

        $this->assertSame([1, 2, 3], $list->toArray());
        $this->assertSame(3, $list->getLength());
    }

    public function testFromIterableBuildsListFromGenerator(): void
    {
        $generator = (function () {
            yield 1;
            yield 2;
            yield 3;
        })();

        $list = DoublyLinkedList::fromIterable($generator);

        // values, length, tail, and every next/previous pair
        $this->assertListStructure($list, [1, 2, 3], 'fromIterable(generator)');
    }

    public function testFromIterableFromSingleValueGeneratorHasNoNeighbours(): void
    {
        $list = DoublyLinkedList::fromIterable((function () {
            yield 9;
        })());

        $this->assertListStructure($list, [9], 'fromIterable(one value)');
        $this->assertNull($this->headNode($list)->getPrevious());
        $this->assertNull($this->headNode($list)->getNext());
    }

    public function testFromIterableIgnoresKeysOfNonArrayIterables(): void
    {
        // The list check only applies to arrays; other iterables are read in
        // order and their keys ignored.
        $generator = (function () {
            yield 'first' => 'a';
            yield 7 => 'b';
            yield 'first' => 'c';
        })();

        $list = DoublyLinkedList::fromIterable($generator);

        $this->assertListStructure($list, ['a', 'b', 'c'], 'fromIterable(keyed generator)');
    }

    public function testFromIterableAcceptsIteratorWithNonListKeys(): void
    {
        // Used to give [null] plus an "Undefined array key" warning when the
        // method read $values[0], $values[1], ...
        $list = DoublyLinkedList::fromIterable(new \ArrayIterator([5 => 'a', 9 => 'b']));

        $this->assertListStructure($list, ['a', 'b'], 'fromIterable(ArrayIterator [5, 9])');
    }

    public function testFromIterableWithEmptyGeneratorReturnsEmptyList(): void
    {
        $generator = (function () {
            yield from [];
        })();

        $this->assertListStructure(DoublyLinkedList::fromIterable($generator), [], 'fromIterable(empty generator)');
    }

    public function testFromIterableCopiesAnotherList(): void
    {
        // A list is iterable (foreach yields its values), so fromIterable()
        // builds an independent copy.
        $source = DoublyLinkedList::of([1, 2, 3]);

        $copy = DoublyLinkedList::fromIterable($source);
        $copy->append(4);
        $source->removeHead();

        $this->assertListStructure($copy, [1, 2, 3, 4], 'copy');
        $this->assertListStructure($source, [2, 3], 'source');
    }

    public function testFromIterableListWorksWithInPlaceChanges(): void
    {
        $list = DoublyLinkedList::fromIterable((function () {
            yield 1;
            yield 2;
        })());

        $list->append(3)->prepend(0)->removeTail()->reverse();

        $this->assertListStructure($list, [2, 1, 0], 'fromIterable(generator) then changes');
    }

    // --- Iteration ---

    public function testForeachYieldsValuesInOrderWithIndexKeys(): void
    {
        $list = DoublyLinkedList::of(['a', 'b', 'c']);

        $seen = [];
        foreach ($list as $index => $value) {
            $seen[$index] = $value;
        }

        $this->assertSame([0 => 'a', 1 => 'b', 2 => 'c'], $seen);
    }

    public function testForeachYieldsValuesNotNodes(): void
    {
        $object = new \stdClass();
        $list = DoublyLinkedList::of([1, null, $object]);

        // Exactly the stored values (same object instance), not node objects.
        $this->assertSame([1, null, $object], iterator_to_array($list));
    }

    public function testForeachMatchesToArray(): void
    {
        $list = DoublyLinkedList::of([3, 1, 2]);

        $this->assertSame($list->toArray(), iterator_to_array($list));
    }

    public function testForeachOnEmptyListYieldsNothing(): void
    {
        $this->assertSame([], iterator_to_array(DoublyLinkedList::empty()));
    }

    public function testForeachCanRunTwice(): void
    {
        $list = DoublyLinkedList::of([1, 2]);

        $this->assertSame([1, 2], iterator_to_array($list));
        $this->assertSame([1, 2], iterator_to_array($list));
    }

    public function testForeachReflectsInPlaceChanges(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $list->prepend(0)->removeTail()->reverse();

        $this->assertSame([2, 1, 0], iterator_to_array($list));
    }

    public function testChangingTheLoopVariableDoesNotChangeTheList(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        foreach ($list as $value) {
            $value = 99;
        }

        $this->assertSame([1, 2, 3], $list->toArray());
    }

    // --- Insertion: prepend / append / insert ---

    public function testPrependAddsValueToFront(): void
    {
        $list = DoublyLinkedList::of([2, 3]);

        $result = $list->prepend(1);

        $this->assertSame([1, 2, 3], $result->toArray());
        $this->assertSame(3, $result->getLength());
    }

    public function testPrependOnEmptyListCreatesSingleNodeList(): void
    {
        $list = DoublyLinkedList::empty();

        $result = $list->prepend(1);

        $this->assertSame([1], $result->toArray());
        $this->assertSame(1, $result->getLength());
    }

    public function testPrependSetsPreviousPointerOnOldHead(): void
    {
        $list = DoublyLinkedList::of([2, 3]);

        $result = $list->prepend(1);

        $newHead = $this->headNode($result);
        $this->assertSame($newHead, $newHead->getNext()->getPrevious());
    }

    public function testPrependChangesListInPlace(): void
    {
        $list = DoublyLinkedList::of([2, 3]);

        $result = $list->prepend(1);

        $this->assertSame($list, $result);
        $this->assertSame([1, 2, 3], $list->toArray());
        $this->assertSame(3, $list->getLength());
    }

    public function testAppendAddsValueToEnd(): void
    {
        $list = DoublyLinkedList::of([1, 2]);

        $result = $list->append(3);

        $this->assertSame([1, 2, 3], $result->toArray());
        $this->assertSame(3, $result->getLength());
    }

    public function testAppendOnEmptyListCreatesSingleNodeList(): void
    {
        $list = DoublyLinkedList::empty();

        $result = $list->append(1);

        $this->assertSame([1], $result->toArray());
        $this->assertSame(1, $result->getLength());
    }

    public function testAppendSetsPreviousPointerOnNewTail(): void
    {
        $list = DoublyLinkedList::of([1, 2]);

        $result = $list->append(3);

        $tail = $this->nodeAt($result, $result->getLength() - 1);
        $this->assertSame(3, $tail->getValue());
        $this->assertSame(2, $tail->getPrevious()->getValue());
    }

    public function testAppendChangesListInPlace(): void
    {
        $list = DoublyLinkedList::of([1, 2]);

        $result = $list->append(3);

        $this->assertSame($list, $result);
        $this->assertSame([1, 2, 3], $list->toArray());
        $this->assertSame(3, $list->getLength());
    }

    public function testInsertAtStartBehavesLikePrepend(): void
    {
        $list = DoublyLinkedList::of([2, 3]);

        $result = $list->insert(1, 0);

        $this->assertSame([1, 2, 3], $result->toArray());
    }

    public function testInsertAtEndBehavesLikeAppend(): void
    {
        $list = DoublyLinkedList::of([1, 2]);

        $result = $list->insert(3, 2);

        $this->assertSame([1, 2, 3], $result->toArray());
    }

    public function testInsertInMiddle(): void
    {
        $list = DoublyLinkedList::of([1, 3]);

        $result = $list->insert(2, 1);

        $this->assertSame([1, 2, 3], $result->toArray());
        $this->assertSame(3, $result->getLength());
    }

    public function testInsertInMiddleLinksPreviousPointerOfInsertedNode(): void
    {
        $list = DoublyLinkedList::of([1, 3]);

        $result = $list->insert(2, 1);

        $middle = $this->nodeAt($result, 1);
        $this->assertSame(1, $middle->getPrevious()->getValue());
    }

    public function testInsertChangesListInPlace(): void
    {
        $list = DoublyLinkedList::of([1, 3]);

        $result = $list->insert(2, 1);

        $this->assertSame($list, $result);
        $this->assertSame([1, 2, 3], $list->toArray());
        $this->assertSame(3, $list->getLength());
    }

    public function testInsertThrowsWhenIndexNegative(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::INDEX_OUT_OF_BOUND);

        $list->insert(99, -1);
    }

    public function testInsertThrowsWhenIndexGreaterThanLength(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::INDEX_OUT_OF_BOUND);

        $list->insert(99, 4);
    }

    // --- insertBefore / insertAfter ---

    public function testInsertBeforeInsertsValueImmediatelyBeforeTarget(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3, 4]);

        $result = $list->insertBefore(3, 99);

        $this->assertSame([1, 2, 99, 3, 4], $result->toArray());
        $this->assertSame(5, $result->getLength());
    }

    public function testInsertBeforeAtHeadPrependsValue(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->insertBefore(1, 0);

        $this->assertSame([0, 1, 2, 3], $result->toArray());
    }

    public function testInsertBeforeChangesListInPlace(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->insertBefore(2, 99);

        $this->assertSame($list, $result);
        $this->assertSame([1, 99, 2, 3], $list->toArray());
        $this->assertSame(4, $list->getLength());
    }

    public function testInsertBeforeThrowsWhenTargetNotFound(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::NO_NODE_WITH_THIS_VALUE);

        $list->insertBefore(99, 0);
    }

    public function testInsertAfterInsertsValueImmediatelyAfterTarget(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3, 4]);

        $result = $list->insertAfter(2, 99);

        $this->assertSame([1, 2, 99, 3, 4], $result->toArray());
        $this->assertSame(5, $result->getLength());
    }

    public function testInsertAfterAtTailAppendsValue(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->insertAfter(3, 99);

        $this->assertSame([1, 2, 3, 99], $result->toArray());
    }

    public function testInsertAfterChangesListInPlace(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->insertAfter(2, 99);

        $this->assertSame($list, $result);
        $this->assertSame([1, 2, 99, 3], $list->toArray());
        $this->assertSame(4, $list->getLength());
    }

    public function testInsertAfterThrowsWhenTargetNotFound(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::NO_NODE_WITH_THIS_VALUE);

        $list->insertAfter(99, 0);
    }

    // --- Removal ---

    public function testRemoveByValueRemovesHeadValue(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->removeByValue(1);

        $this->assertSame([2, 3], $result->toArray());
        $this->assertSame(2, $result->getLength());
    }

    public function testRemoveByValueRemovesMiddleValue(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->removeByValue(2);

        $this->assertSame([1, 3], $result->toArray());
    }

    public function testRemoveByValueRemovesTailValue(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->removeByValue(3);

        $this->assertSame([1, 2], $result->toArray());
    }

    public function testRemoveByValueChangesListInPlace(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->removeByValue(2);

        $this->assertSame($list, $result);
        $this->assertSame([1, 3], $list->toArray());
        $this->assertSame(2, $list->getLength());
    }

    public function testRemoveByValueThrowsWhenValueNotFound(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::NO_NODE_WITH_THIS_VALUE);

        $list->removeByValue(99);
    }

    public function testRemoveByValueThrowsWhenListEmpty(): void
    {
        $list = DoublyLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_IS_EMPTY);

        $list->removeByValue(1);
    }

    public function testClearEmptiesTheList(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->clear();

        $this->assertSame(0, $result->getLength());
        $this->assertSame([], $result->toArray());
    }

    public function testClearOnAnEmptyListDoesNothing(): void
    {
        $list = DoublyLinkedList::empty();
        $modCount = new \ReflectionProperty($list, 'modCount');

        $this->assertSame($list, $list->clear(), 'returns the same list');
        $this->assertTrue($list->isEmpty());
        $this->assertSame([], $list->toArray());
        $this->assertSame(0, $modCount->getValue($list), 'a call that changes nothing is not a change');
    }

    public function testClearOnAnEmptyListCanBeChained(): void
    {
        $list = DoublyLinkedList::empty();

        $list->clear()->append(1)->append(2);

        $this->assertSame([1, 2], $list->toArray());
    }

    public function testClearAndKeepHeadKeepsOnlyFirstValue(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->clearAndKeepHead();

        $this->assertSame(1, $result->getLength());
        $this->assertSame([1], $result->toArray());
    }

    public function testClearAndKeepHeadOnAnEmptyListDoesNothing(): void
    {
        $list = DoublyLinkedList::empty();
        $modCount = new \ReflectionProperty($list, 'modCount');

        $this->assertSame($list, $list->clearAndKeepHead(), 'returns the same list');
        $this->assertTrue($list->isEmpty());
        $this->assertSame([], $list->toArray());
        $this->assertSame(0, $modCount->getValue($list), 'a call that changes nothing is not a change');
    }

    public function testClearAndKeepHeadOnAnEmptyListCanBeChained(): void
    {
        $list = DoublyLinkedList::empty();

        $list->clearAndKeepHead()->append(1)->append(2)->clearAndKeepHead();

        $this->assertSame([1], $list->toArray());
    }

    public function testRemoveAtRemovesHead(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->removeAt(0);

        $this->assertSame([2, 3], $result->toArray());
    }

    public function testRemoveAtRemovesMiddleElement(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->removeAt(1);

        $this->assertSame([1, 3], $result->toArray());
        $this->assertSame(2, $result->getLength());
    }

    public function testRemoveAtRemovesLastElement(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->removeAt(2);

        $this->assertSame([1, 2], $result->toArray());
    }

    public function testRemoveAtChangesListInPlace(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->removeAt(1);

        $this->assertSame($list, $result);
        $this->assertSame([1, 3], $list->toArray());
        $this->assertSame(2, $list->getLength());
    }

    public function testRemoveAtThrowsForNegativeIndex(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::INDEX_OUT_OF_BOUND);

        $list->removeAt(-1);
    }

    public function testRemoveAtThrowsForIndexEqualToLength(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::INDEX_OUT_OF_BOUND);

        $list->removeAt(3);
    }

    public function testRemoveHeadDropsFirstValue(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->removeHead();

        $this->assertSame([2, 3], $result->toArray());
        $this->assertSame(2, $result->getLength());
    }

    public function testRemoveHeadThrowsWhenListEmpty(): void
    {
        $list = DoublyLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_IS_EMPTY);

        $list->removeHead();
    }

    public function testRemoveTailDropsLastValue(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->removeTail();

        $this->assertSame([1, 2], $result->toArray());
        $this->assertSame(2, $result->getLength());
    }

    public function testRemoveTailOnSingleElementListReturnsEmptyList(): void
    {
        $list = DoublyLinkedList::of([1]);

        $result = $list->removeTail();

        $this->assertSame(0, $result->getLength());
        $this->assertSame([], $result->toArray());
    }

    public function testRemoveTailChangesListInPlace(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->removeTail();

        $this->assertSame($list, $result);
        $this->assertSame([1, 2], $list->toArray());
        $this->assertSame(2, $list->getLength());
    }

    public function testRemoveTailThrowsWhenListEmpty(): void
    {
        $list = DoublyLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_IS_EMPTY);

        $list->removeTail();
    }

    // --- Access ---

    public function testGetReturnsValueAtIndex(): void
    {
        $list = DoublyLinkedList::of([10, 20, 30]);

        $this->assertSame(10, $list->get(0));
        $this->assertSame(20, $list->get(1));
        $this->assertSame(30, $list->get(2));
    }

    public function testGetReturnsValueNotNode(): void
    {
        $list = DoublyLinkedList::of(['a', 'b']);

        $this->assertNotInstanceOf(DoublyLinkedListNode::class, $list->get(0));
        $this->assertSame('a', $list->get(0));
    }

    public function testGetReturnsStoredNullValue(): void
    {
        $list = DoublyLinkedList::of([1, null, 3]);

        $this->assertNull($list->get(1));
    }

    public function testGetReturnsSameObjectInstance(): void
    {
        $object = new \stdClass();
        $list = DoublyLinkedList::of([1, $object]);

        $this->assertSame($object, $list->get(1));
    }

    public function testGetReflectsInPlaceChanges(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $list->prepend(0)->removeTail();

        $this->assertSame(0, $list->get(0));
        $this->assertSame(2, $list->get(2));
    }

    public function testGetThrowsIndexOutOfBoundOnNonEmptyList(): void
    {
        $list = DoublyLinkedList::of([1, 2]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::INDEX_OUT_OF_BOUND);

        $list->get(2);
    }

    public function testGetThrowsWhenListEmpty(): void
    {
        $list = DoublyLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_IS_EMPTY);

        $list->get(0);
    }

    public function testGetThrowsForNegativeIndex(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::INDEX_OUT_OF_BOUND);

        $list->get(-1);
    }

    public function testGetThrowsForIndexOutOfBounds(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::INDEX_OUT_OF_BOUND);

        $list->get(3);
    }

    public function testGetTailReturnsLastValue(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->assertSame(3, $list->getTail());
    }

    public function testGetTailReturnsValueNotNode(): void
    {
        $list = DoublyLinkedList::of(['a', 'b']);

        $this->assertNotInstanceOf(DoublyLinkedListNode::class, $list->getTail());
        $this->assertSame('b', $list->getTail());
    }

    public function testGetTailOnSingleElementListReturnsThatValue(): void
    {
        $this->assertSame(7, DoublyLinkedList::of([7])->getTail());
    }

    public function testGetTailReturnsStoredNullValue(): void
    {
        $this->assertNull(DoublyLinkedList::of([1, null])->getTail());
    }

    public function testGetTailFollowsAppendAndRemoveTail(): void
    {
        $list = DoublyLinkedList::of([1, 2]);

        $this->assertSame(3, $list->append(3)->getTail());
        $this->assertSame(2, $list->removeTail()->getTail());
    }

    public function testGetTailThrowsWhenListEmpty(): void
    {
        $list = DoublyLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_IS_EMPTY);

        $list->getTail();
    }

    public function testContainsReturnsTrueWhenValueFound(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->assertTrue($list->contains(1));
        $this->assertTrue($list->contains(2));
        $this->assertTrue($list->contains(3));
    }

    public function testContainsReturnsFalseWhenValueNotFound(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->assertFalse($list->contains(99));
        $this->assertFalse($list->contains('1'), 'strict comparison: the string "1" is not the int 1');
        $this->assertListStructure($list, [1, 2, 3], 'contains() must not change the list');
    }

    public function testContainsReturnsFalseWhenListEmpty(): void
    {
        $this->assertFalse(DoublyLinkedList::empty()->contains(1));
        $this->assertFalse(DoublyLinkedList::empty()->contains(null));
    }

    public function testIndexOfReturnsMatchingIndex(): void
    {
        $list = DoublyLinkedList::of([10, 20, 30]);

        $this->assertSame(2, $list->indexOf(30));
    }

    public function testIndexOfReturnsMinusOneWhenValueNotFound(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->assertSame(-1, $list->indexOf(99));
        $this->assertSame([1, 2, 3], $list->toArray(), 'a failed lookup does not change the list');
    }

    public function testIndexOfComparesStrictlySoALooseMatchReturnsMinusOne(): void
    {
        $list = DoublyLinkedList::of([1, 0, null]);

        $this->assertSame(-1, $list->indexOf('1'));
        $this->assertSame(-1, $list->indexOf(false));
        $this->assertSame(2, $list->indexOf(null));
    }

    public function testIndexOfReturnsTheFirstOccurrence(): void
    {
        $list = DoublyLinkedList::of([5, 7, 5, 7]);

        $this->assertSame(0, $list->indexOf(5));
        $this->assertSame(1, $list->indexOf(7));
    }

    public function testIndexOfOnASingleValueList(): void
    {
        $list = DoublyLinkedList::of([42]);

        $this->assertSame(0, $list->indexOf(42));
        $this->assertSame(-1, $list->indexOf(41));
    }

    public function testInsertBeforeOrAfterAMissingTargetLeavesTheListUnchanged(): void
    {
        // insertBefore()/insertAfter() find the target with indexOf(): a -1 from it
        // must become NO_NODE_WITH_THIS_VALUE, never an index (insertAfter() used to
        // put the value at the head).
        foreach (['insertBefore', 'insertAfter'] as $method) {
            $list = DoublyLinkedList::of([1, 2, 3]);
            try {
                $list->$method(99, 0);
                $this->fail("$method should throw for a missing target");
            } catch (InvalidArgumentException $e) {
                $this->assertSame(ErrorMessages::NO_NODE_WITH_THIS_VALUE, $e->getMessage());
            }
            $this->assertSame([1, 2, 3], $list->toArray(), "$method left the list unchanged");
        }
    }

    public function testIndexOfThrowsWhenListEmpty(): void
    {
        $list = DoublyLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_IS_EMPTY);

        $list->indexOf(1);
    }

    // --- Transformations ---

    public function testReverseFlipsOrderOfValues(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->reverse();

        $this->assertSame([3, 2, 1], $result->toArray());
        $this->assertSame(3, $result->getLength());
    }

    public function testReverseOnAnEmptyListDoesNothing(): void
    {
        $list = DoublyLinkedList::empty();
        $modCount = new \ReflectionProperty($list, 'modCount');

        $this->assertSame($list, $list->reverse(), 'returns the same list');
        $this->assertTrue($list->isEmpty());
        $this->assertSame([], $list->toArray());
        $this->assertSame(0, $modCount->getValue($list), 'a call that changes nothing is not a change');
    }

    public function testReverseOnAnEmptyListCanBeChained(): void
    {
        $list = DoublyLinkedList::empty();

        $list->reverse()->append(1)->append(2);

        $this->assertSame([1, 2], $list->toArray());
    }

    public function testToArrayReturnsValuesInOrder(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->assertSame([1, 2, 3], $list->toArray());
    }

    public function testToArrayReturnsValuesNotNodes(): void
    {
        $object = new \stdClass();
        $list = DoublyLinkedList::of(['a', null, $object]);

        $this->assertSame(['a', null, $object], $list->toArray());
    }

    public function testChangingTheReturnedArrayDoesNotChangeTheList(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $values = $list->toArray();
        $values[0] = 99;

        $this->assertSame([1, 2, 3], $list->toArray());
    }

    public function testToArrayOnEmptyListReturnsEmptyArray(): void
    {
        $list = DoublyLinkedList::empty();

        $this->assertSame([], $list->toArray());
    }

    // --- Functional ---

    public function testMapTransformsEachValue(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->map(fn($value) => $value * 2);

        $this->assertSame([2, 4, 6], $result->toArray());
    }

    public function testMapOnEmptyListReturnsEmptyList(): void
    {
        $list = DoublyLinkedList::empty();

        $result = $list->map(fn($value) => $value * 2);

        $this->assertSame(0, $result->getLength());
    }

    public function testFilterKeepsOnlyMatchingValues(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3, 4, 5]);

        $result = $list->filter(fn($value) => $value % 2 === 0);

        $this->assertSame([2, 4], $result->toArray());
    }

    public function testFilterOnEmptyListReturnsEmptyList(): void
    {
        $list = DoublyLinkedList::empty();

        $result = $list->filter(fn($value) => true);

        $this->assertSame(0, $result->getLength());
    }

    public function testReduceAccumulatesOverValues(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3, 4]);

        $sum = $list->reduce(fn($carry, $value) => $carry + $value, 0);

        $this->assertSame(10, $sum);
    }

    public function testReduceOnEmptyListReturnsInitialValue(): void
    {
        $list = DoublyLinkedList::empty();

        $result = $list->reduce(fn($carry, $value) => $carry + $value, 42);

        $this->assertSame(42, $result);
    }

    // --- Mutable behavior ---

    public function testRemoveHeadChangesListInPlace(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->removeHead();

        $this->assertSame($list, $result);
        $this->assertSame([2, 3], $list->toArray());
        $this->assertSame(2, $list->getLength());
    }

    public function testClearChangesListInPlace(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->clear();

        $this->assertSame($list, $result);
        $this->assertSame([], $list->toArray());
        $this->assertSame(0, $list->getLength());
        $this->assertSame([], $list->toArray());
    }

    public function testClearAndKeepHeadChangesListInPlace(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->clearAndKeepHead();

        $this->assertSame($list, $result);
        $this->assertSame([1], $list->toArray());
        $this->assertSame(1, $list->getLength());
    }

    public function testReverseChangesListInPlace(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->reverse();

        $this->assertSame($list, $result);
        $this->assertSame([3, 2, 1], $list->toArray());
        $this->assertSame(3, $list->getLength());
    }

    public function testReverseTwiceRestoresOrder(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3, 4]);

        $list->reverse()->reverse();

        $this->assertSame([1, 2, 3, 4], $list->toArray());
    }

    public function testReverseSingleElementList(): void
    {
        $list = DoublyLinkedList::of([1]);

        $list->reverse();

        $this->assertSame([1], $list->toArray());
        $this->assertSame(1, $list->getLength());
    }

    public function testMutatingMethodsCanBeChained(): void
    {
        $list = DoublyLinkedList::empty();

        $result = $list
            ->append(2)
            ->prepend(1)
            ->append(4)
            ->insert(3, 2)
            ->insertAfter(4, 5)
            ->insertBefore(1, 0)
            ->removeByValue(5)
            ->removeAt(0)
            ->removeTail()
            ->append(9)
            ->removeHead();

        $this->assertSame($list, $result);
        $this->assertSame([2, 3, 9], $list->toArray());
        $this->assertSame(3, $list->getLength());
    }

    public function testMapReturnsNewListAndKeepsOriginal(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->map(fn($value) => $value * 2);

        $this->assertNotSame($list, $result);
        $this->assertSame([1, 2, 3], $list->toArray());
        $this->assertSame([2, 4, 6], $result->toArray());
    }

    public function testFilterReturnsNewListAndKeepsOriginal(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3, 4]);

        $result = $list->filter(fn($value) => $value % 2 === 0);

        $this->assertNotSame($list, $result);
        $this->assertSame([1, 2, 3, 4], $list->toArray());
        $this->assertSame([2, 4], $result->toArray());
    }

    public function testMappedListIsIndependentOfOriginal(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);
        $copy = $list->map(fn($value) => $value);

        $list->append(4)->removeHead();

        $this->assertSame([1, 2, 3], $copy->toArray());
        $this->assertSame([2, 3, 4], $list->toArray());
    }

    public function testStructureStaysValidAfterEveryOperation(): void
    {
        $list = DoublyLinkedList::empty();
        $expected = [];
        $this->assertListStructure($list, $expected);

        $steps = [
            [fn($l) => $l->append(1), fn(&$e) => $e[] = 1],
            [fn($l) => $l->prepend(0), fn(&$e) => array_unshift($e, 0)],
            [fn($l) => $l->append(3), fn(&$e) => $e[] = 3],
            [fn($l) => $l->insert(2, 2), fn(&$e) => array_splice($e, 2, 0, [2])],
            [fn($l) => $l->insert(4, 4), fn(&$e) => $e[] = 4],
            [fn($l) => $l->insertBefore(3, 9), fn(&$e) => array_splice($e, 3, 0, [9])],
            [fn($l) => $l->insertAfter(4, 8), fn(&$e) => $e[] = 8],
            [fn($l) => $l->reverse(), fn(&$e) => $e = array_reverse($e)],
            [fn($l) => $l->removeAt(3), fn(&$e) => array_splice($e, 3, 1)],
            [fn($l) => $l->removeByValue(8), fn(&$e) => array_shift($e)],
            [fn($l) => $l->removeByValue(0), fn(&$e) => array_pop($e)],
            [fn($l) => $l->removeTail(), fn(&$e) => array_pop($e)],
            [fn($l) => $l->removeHead(), fn(&$e) => array_shift($e)],
            [fn($l) => $l->append(7), fn(&$e) => $e[] = 7],
            [fn($l) => $l->removeAt(2), fn(&$e) => array_splice($e, 2, 1)],
            [fn($l) => $l->clearAndKeepHead(), fn(&$e) => $e = [$e[0]]],
            [fn($l) => $l->removeTail(), fn(&$e) => $e = []],
            [fn($l) => $l->prepend(5), fn(&$e) => $e = [5]],
            [fn($l) => $l->clear(), fn(&$e) => $e = []],
        ];

        foreach ($steps as $i => [$operation, $model]) {
            $operation($list);
            $model($expected);
            $this->assertListStructure($list, $expected, "after step $i");
        }
    }

    public function testPreviousLinksAreCorrectAfterRemoveHeadAndReverse(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $list->removeHead();
        $this->assertNull($this->headNode($list)->getPrevious());

        $list->append(4)->reverse();
        $this->assertNull($this->headNode($list)->getPrevious());
        $this->assertListStructure($list, [4, 3, 2]);
    }
    /**
     * Every method that changes the list, called inside foreach while the
     * first value is being visited, with the list it leaves behind.
     *
     * @return array<string, array{callable(DoublyLinkedList): mixed, list<int>}>
     */
    public static function changeDuringIterationProvider(): array
    {
        return [
            'prepend' => [fn ($l) => $l->prepend(0), [0, 1, 2, 3]],
            'append' => [fn ($l) => $l->append(4), [1, 2, 3, 4]],
            'insert at 0' => [fn ($l) => $l->insert(0, 0), [0, 1, 2, 3]],
            'insert in the middle' => [fn ($l) => $l->insert(9, 1), [1, 9, 2, 3]],
            'insertBefore' => [fn ($l) => $l->insertBefore(2, 9), [1, 9, 2, 3]],
            'insertAfter' => [fn ($l) => $l->insertAfter(2, 9), [1, 2, 9, 3]],
            'removeByValue (the current value)' => [fn ($l) => $l->removeByValue(1), [2, 3]],
            'removeByValue (a later value)' => [fn ($l) => $l->removeByValue(2), [1, 3]],
            'removeAt' => [fn ($l) => $l->removeAt(1), [1, 3]],
            'removeHead' => [fn ($l) => $l->removeHead(), [2, 3]],
            'removeTail' => [fn ($l) => $l->removeTail(), [1, 2]],
            'clear' => [fn ($l) => $l->clear(), []],
            'clearAndKeepHead' => [fn ($l) => $l->clearAndKeepHead(), [1]],
            'reverse' => [fn ($l) => $l->reverse(), [3, 2, 1]],
        ];
    }

    #[DataProvider('changeDuringIterationProvider')]
    public function testChangingTheListDuringForeachThrows(callable $change, array $expectedAfter): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);
        $seen = [];

        try {
            foreach ($list as $value) {
                $seen[] = $value;
                if ($value === 1) {
                    $change($list);
                }
            }
            $this->fail('Expected a ConcurrentModificationException');
        } catch (ConcurrentModificationException $e) {
            $this->assertSame(ErrorMessages::LINKEDLIST_CHANGED_DURING_ITERATION, $e->getMessage());
        }

        $this->assertSame([1], $seen, 'the loop stops at the next step after the change');
        $this->assertListStructure($list, $expectedAfter, 'the change itself is kept');
    }

    /**
     * Every method that changes the list, called inside foreach at every
     * position of [1, 2, 3] (first, middle and last value). Each one must
     * make the loop throw at its next step, including a change made while the
     * last value is visited, where the loop has no next value left.
     *
     * @return array<string, array{callable(DoublyLinkedList, int): mixed, int}>
     */
    public static function changeAtEveryPositionDuringForeachProvider(): array
    {
        $changes = [
            'prepend' => fn (DoublyLinkedList $l, int $at) => $l->prepend(0),
            'append' => fn (DoublyLinkedList $l, int $at) => $l->append(9),
            'insert at 0' => fn (DoublyLinkedList $l, int $at) => $l->insert(0, 0),
            'insert at the end' => fn (DoublyLinkedList $l, int $at) => $l->insert(9, $l->getLength()),
            'insertBefore the current value' => fn (DoublyLinkedList $l, int $at) => $l->insertBefore($at, 9),
            'insertAfter the current value' => fn (DoublyLinkedList $l, int $at) => $l->insertAfter($at, 9),
            'removeByValue (the current value)' => fn (DoublyLinkedList $l, int $at) => $l->removeByValue($at),
            'removeAt 0' => fn (DoublyLinkedList $l, int $at) => $l->removeAt(0),
            'removeAt (the current index)' => fn (DoublyLinkedList $l, int $at) => $l->removeAt($at - 1),
            'removeHead' => fn (DoublyLinkedList $l, int $at) => $l->removeHead(),
            'removeTail' => fn (DoublyLinkedList $l, int $at) => $l->removeTail(),
            'clear' => fn (DoublyLinkedList $l, int $at) => $l->clear(),
            'clearAndKeepHead' => fn (DoublyLinkedList $l, int $at) => $l->clearAndKeepHead(),
            'reverse' => fn (DoublyLinkedList $l, int $at) => $l->reverse(),
        ];
        $positions = [1 => 'first', 2 => 'middle', 3 => 'last'];

        $cases = [];
        foreach ($changes as $name => $change) {
            foreach ($positions as $at => $where) {
                $cases["$name at the $where value"] = [$change, $at];
            }
        }

        return $cases;
    }

    #[DataProvider('changeAtEveryPositionDuringForeachProvider')]
    public function testChangingTheListAtAnyPositionDuringForeachThrows(callable $change, int $at): void
    {
        $expectedAfter = DoublyLinkedList::of([1, 2, 3]);
        $change($expectedAfter, $at);

        $list = DoublyLinkedList::of([1, 2, 3]);
        $seen = [];

        try {
            foreach ($list as $value) {
                $seen[] = $value;
                if (count($seen) === $at) {
                    $change($list, $at);
                }
            }
            $this->fail('Expected a ConcurrentModificationException');
        } catch (ConcurrentModificationException $e) {
            $this->assertSame(ErrorMessages::LINKEDLIST_CHANGED_DURING_ITERATION, $e->getMessage());
        }

        $this->assertSame(array_slice([1, 2, 3], 0, $at), $seen, 'the loop stops right after the change');
        $this->assertSame($expectedAfter->toArray(), $list->toArray(), 'the change itself is kept');
    }

    public function testChangingASingleValueListDuringForeachThrows(): void
    {
        $list = DoublyLinkedList::of([1]);

        $this->expectException(ConcurrentModificationException::class);
        foreach ($list as $value) {
            $list->removeHead();
        }
    }

    public function testClearingAnEmptiedListAgainDoesNothing(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);
        $modCount = new \ReflectionProperty($list, 'modCount');

        $list->clear();
        $afterFirstClear = $modCount->getValue($list);
        $list->clear();

        $this->assertSame([], $list->toArray());
        $this->assertSame($afterFirstClear, $modCount->getValue($list), 'only the first clear() counts');
    }

    public function testClearReverseOrClearAndKeepHeadOnAnEmptyListDuringAnIterationOfAnotherListDoesNotThrow(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);
        $empty = DoublyLinkedList::empty();
        $seen = [];

        foreach ($list as $value) {
            $seen[] = $value;
            $empty->clear()->reverse()->clearAndKeepHead();
        }

        $this->assertSame([1, 2, 3], $seen);
    }

    public function testConcurrentModificationExceptionIsARuntimeException(): void
    {
        $list = DoublyLinkedList::of([1, 2]);

        $this->expectException(\RuntimeException::class);

        $appended = false;
        foreach ($list as $value) {
            if (!$appended) {
                $list->append(9);   // once, so a missing check fails instead of looping forever
                $appended = true;
            }
        }
    }

    public function testReadingTheListDuringForeachDoesNotThrow(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);
        $seen = [];

        foreach ($list as $value) {
            $seen[] = $value;
            $list->get(0);
            $list->getTail();
            $list->contains(2);
            $list->indexOf(3);
            $list->toArray();
            $list->getLength();
            $list->map(fn ($v) => $v * 2);
            $list->filter(fn ($v) => $v > 1);
            $list->reduce(fn ($carry, $v) => $carry + $v, 0);
        }

        $this->assertSame([1, 2, 3], $seen);
    }

    public function testAFailedChangeDuringForeachDoesNotThrow(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);
        $seen = [];

        foreach ($list as $value) {
            $seen[] = $value;
            try {
                $list->removeByValue(99);
            } catch (InvalidArgumentException) {
                // nothing was removed, so the loop may go on
            }
        }

        $this->assertSame([1, 2, 3], $seen);
    }

    public function testNestedForeachOverTheSameListDoesNotThrow(): void
    {
        $list = DoublyLinkedList::of([1, 2]);
        $pairs = [];

        foreach ($list as $a) {
            foreach ($list as $b) {
                $pairs[] = [$a, $b];
            }
        }

        $this->assertSame([[1, 1], [1, 2], [2, 1], [2, 2]], $pairs);
    }

    public function testChangingTheListAfterBreakThenLoopingAgainWorks(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        foreach ($list as $value) {
            break;
        }
        $list->append(4);

        $this->assertSame([1, 2, 3, 4], iterator_to_array($list));
    }

    /**
     * @return array<string, array{callable(DoublyLinkedList): mixed, list<int>}>
     */
    public static function changeOnCloneProvider(): array
    {
        return [
            'append' => [fn ($l) => $l->append(4), [1, 2, 3, 4]],
            'prepend' => [fn ($l) => $l->prepend(0), [0, 1, 2, 3]],
            'insert' => [fn ($l) => $l->insert(9, 1), [1, 9, 2, 3]],
            'removeHead' => [fn ($l) => $l->removeHead(), [2, 3]],
            'removeTail' => [fn ($l) => $l->removeTail(), [1, 2]],
            'removeAt' => [fn ($l) => $l->removeAt(1), [1, 3]],
            'removeByValue' => [fn ($l) => $l->removeByValue(3), [1, 2]],
            'clear' => [fn ($l) => $l->clear(), []],
            'clearAndKeepHead' => [fn ($l) => $l->clearAndKeepHead(), [1]],
            'reverse' => [fn ($l) => $l->reverse(), [3, 2, 1]],
        ];
    }

    #[DataProvider('changeOnCloneProvider')]
    public function testChangingACloneDoesNotChangeTheOriginal(callable $change, array $expectedCopy): void
    {
        $original = DoublyLinkedList::of([1, 2, 3]);
        $copy = clone $original;

        $change($copy);

        $this->assertListStructure($copy, $expectedCopy, 'the copy changed');
        $this->assertListStructure($original, [1, 2, 3], 'the original is untouched');
    }

    public function testChangingTheOriginalDoesNotChangeTheClone(): void
    {
        $original = DoublyLinkedList::of([1, 2, 3]);
        $copy = clone $original;

        $original->append(4)->removeHead()->reverse();

        $this->assertListStructure($original, [4, 3, 2]);
        $this->assertListStructure($copy, [1, 2, 3]);
    }

    public function testCloneSharesNoNodes(): void
    {
        $original = DoublyLinkedList::of([1, 2, 3]);
        $copy = clone $original;

        for ($i = 0; $i < 3; $i++) {
            $this->assertNotSame($this->nodeAt($original, $i), $this->nodeAt($copy, $i), "node $i");
        }
    }

    public function testCloneOfAnEmptyList(): void
    {
        $original = DoublyLinkedList::empty();
        $copy = clone $original;

        $copy->append(1);

        $this->assertListStructure($original, []);
        $this->assertListStructure($copy, [1]);
    }

    public function testACloneStartsWithAFreshChangeCounter(): void
    {
        $original = DoublyLinkedList::of([1, 2]);
        $original->append(3)->removeHead()->append(4);   // the original's counter is 3
        $copy = clone $original;
        $modCount = new \ReflectionProperty($copy, 'modCount');

        $this->assertSame(0, $modCount->getValue($copy), 'a copy is a new list: building it is not a change');

        $copy->append(5);

        $this->assertSame(1, $modCount->getValue($copy), 'one change on the copy counts once');
        $this->assertSame(3, $modCount->getValue($original), 'the original keeps its own counter');
    }

    public function testCloneKeepsValuesAndObjectIdentity(): void
    {
        $object = new \stdClass();
        $original = DoublyLinkedList::of([null, $object, 'a']);
        $copy = clone $original;

        $this->assertSame([null, $object, 'a'], $copy->toArray(), 'values are copied, objects by reference');
    }

    public function testACloneCanBeIteratedAndChangedDuringTheOriginalsForeach(): void
    {
        $original = DoublyLinkedList::of([1, 2, 3]);
        $seen = [];

        foreach ($original as $value) {
            $seen[] = $value;
            if (count($seen) > 3) {
                break;   // a clone sharing nodes would make this loop endless
            }
            $copy = clone $original;
            $copy->append($value);
        }

        $this->assertSame([1, 2, 3], $seen);
    }

    // Changing the list inside a map() / filter() / reduce() callback

    /**
     * @return array<string, array{callable(DoublyLinkedList): mixed, list<int>}>
     */
    public static function changeInCallbackProvider(): array
    {
        // No change is allowed while the list is iterated, callbacks included.
        // Before the check, a callback that appended made the loop run forever
        // (it visited the new nodes too) and one that removed the visited value
        // made it stop early without an error.
        return [
            'removeHead (the visited value)' => [fn ($l) => $l->removeHead(), [2, 3]],
            'removeByValue (the visited value)' => [fn ($l) => $l->removeByValue(1), [2, 3]],
            'removeAt(0) (the visited value)' => [fn ($l) => $l->removeAt(0), [2, 3]],
            'append' => [fn ($l) => $l->append(4), [1, 2, 3, 4]],
            'removeTail' => [fn ($l) => $l->removeTail(), [1, 2]],
            'clear' => [fn ($l) => $l->clear(), []],
            'reverse' => [fn ($l) => $l->reverse(), [3, 2, 1]],
        ];
    }

    #[DataProvider('changeInCallbackProvider')]
    public function testChangingTheListInsideAMapCallbackThrows(callable $change, array $expectedAfter): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);
        $calls = 0;

        $this->assertCallbackChangeThrows(function () use ($list, $change, &$calls): void {
            $list->map(function ($value) use ($list, $change, &$calls) {
                if (++$calls > 50) {
                    $this->fail('the loop never stopped');
                }
                if ($calls === 1) {
                    $change($list);
                }
                return $value;
            });
        });

        $this->assertSame(1, $calls, 'map() stops right after the callback that changed the list');
        $this->assertListStructure($list, $expectedAfter, 'the change itself is kept');
    }

    #[DataProvider('changeInCallbackProvider')]
    public function testChangingTheListInsideAFilterCallbackThrows(callable $change, array $expectedAfter): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);
        $calls = 0;

        $this->assertCallbackChangeThrows(function () use ($list, $change, &$calls): void {
            $list->filter(function () use ($list, $change, &$calls): bool {
                if (++$calls > 50) {
                    $this->fail('the loop never stopped');
                }
                if ($calls === 1) {
                    $change($list);
                }
                return true;
            });
        });

        $this->assertSame(1, $calls, 'filter() stops right after the callback that changed the list');
        $this->assertListStructure($list, $expectedAfter, 'the change itself is kept');
    }

    #[DataProvider('changeInCallbackProvider')]
    public function testChangingTheListInsideAReduceCallbackThrows(callable $change, array $expectedAfter): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);
        $calls = 0;

        $this->assertCallbackChangeThrows(function () use ($list, $change, &$calls): void {
            $list->reduce(function ($carry) use ($list, $change, &$calls) {
                if (++$calls > 50) {
                    $this->fail('the loop never stopped');
                }
                if ($calls === 1) {
                    $change($list);
                }
                return $carry;
            }, 0);
        });

        $this->assertSame(1, $calls, 'reduce() stops right after the callback that changed the list');
        $this->assertListStructure($list, $expectedAfter, 'the change itself is kept');
    }

    public function testReadingTheListInsideCallbacksDoesNotThrow(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->assertSame([3, 3, 3], $list->map(fn () => $list->getLength())->toArray());
        $this->assertSame([2], $list->filter(fn ($v) => $list->indexOf($v) === 1)->toArray());
        $this->assertSame(6, $list->reduce(fn ($c, $v) => $c + $list->get($v - 1), 0));
    }

    private function assertCallbackChangeThrows(callable $run): void
    {
        try {
            $run();
            $this->fail('Expected a ConcurrentModificationException');
        } catch (ConcurrentModificationException $e) {
            $this->assertSame(ErrorMessages::LINKEDLIST_CHANGED_DURING_ITERATION, $e->getMessage());
        }
    }

    // isEmpty()

    /**
     * @return array<string, array{callable(): DoublyLinkedList, bool}>
     */
    public static function isEmptyProvider(): array
    {
        return [
            'empty()' => [fn () => DoublyLinkedList::empty(), true],
            'of([])' => [fn () => DoublyLinkedList::of([]), true],
            'fromIterable() of an empty generator' => [fn () => DoublyLinkedList::fromIterable((fn () => yield from [])()), true],
            'one value' => [fn () => DoublyLinkedList::of([1]), false],
            'a stored null' => [fn () => DoublyLinkedList::of([null]), false],
            'several values' => [fn () => DoublyLinkedList::of([1, 2, 3]), false],
            'after append() on an empty list' => [fn () => DoublyLinkedList::empty()->append(1), false],
            'after removing the only value' => [fn () => DoublyLinkedList::of([1])->removeHead(), true],
            'after removeTail() on one value' => [fn () => DoublyLinkedList::of([1])->removeTail(), true],
            'after clear()' => [fn () => DoublyLinkedList::of([1, 2])->clear(), true],
            'after clearAndKeepHead()' => [fn () => DoublyLinkedList::of([1, 2])->clearAndKeepHead(), false],
            'a filter() that keeps nothing' => [fn () => DoublyLinkedList::of([1, 2])->filter(fn () => false), true],
        ];
    }

    #[DataProvider('isEmptyProvider')]
    public function testIsEmpty(callable $build, bool $expected): void
    {
        $list = $build();

        $this->assertSame($expected, $list->isEmpty());
        $this->assertSame($list->getLength() === 0, $list->isEmpty(), 'isEmpty() agrees with getLength()');
    }

    // equals()

    public function testEqualsIsTrueForTheSameValuesInTheSameOrder(): void
    {
        $this->assertTrue(DoublyLinkedList::of([1, 'a', null])->equals(DoublyLinkedList::of([1, 'a', null])));
    }

    public function testEqualsIsTrueForTwoEmptyListsAndForTheListItself(): void
    {
        $list = DoublyLinkedList::of([1, 2]);

        $this->assertTrue(DoublyLinkedList::empty()->equals(DoublyLinkedList::empty()));
        $this->assertTrue($list->equals($list));
    }

    /**
     * @return array<string, array{list<mixed>, list<mixed>}>
     */
    public static function unequalValuesProvider(): array
    {
        return [
            'different order' => [[1, 2, 3], [3, 2, 1]],
            'shorter' => [[1, 2, 3], [1, 2]],
            'longer' => [[1, 2], [1, 2, 3]],
            'one value differs' => [[1, 2, 3], [1, 9, 3]],
            'empty vs not empty' => [[], [1]],
            "'1' vs 1 (strict)" => [['1'], [1]],
            'null vs 0 (strict)' => [[null], [0]],
            'true vs 1 (strict)' => [[true], [1]],
            '1.0 vs 1 (strict)' => [[1.0], [1]],
        ];
    }

    #[DataProvider('unequalValuesProvider')]
    public function testEqualsIsFalseWhenTheValuesDiffer(array $values, array $otherValues): void
    {
        $this->assertFalse(DoublyLinkedList::of($values)->equals(DoublyLinkedList::of($otherValues)));
        $this->assertFalse(DoublyLinkedList::of($otherValues)->equals(DoublyLinkedList::of($values)));
    }

    public function testEqualsComparesObjectsByIdentity(): void
    {
        $object = new \stdClass();

        $this->assertTrue(DoublyLinkedList::of([$object])->equals(DoublyLinkedList::of([$object])));
        $this->assertFalse(DoublyLinkedList::of([new \stdClass()])->equals(DoublyLinkedList::of([new \stdClass()])));
    }

    // --- Value equality: GeneralArrayAlgorithms::equals() (=== except NAN equals NAN) ---

    public function testContainsAndIndexOfFindNan(): void
    {
        $list = DoublyLinkedList::of([1, NAN, 3]);

        $this->assertTrue($list->contains(NAN));
        $this->assertSame(1, $list->indexOf(NAN));
    }

    /**
     * @return array<string, array{list<mixed>, list<mixed>}>
     */
    public static function removeNanProvider(): array
    {
        return [
            'NAN at the head' => [[NAN, 1, 2], [1, 2]],
            'NAN in the middle' => [[1, NAN, 2], [1, 2]],
            'NAN at the tail' => [[1, 2, NAN], [1, 2]],
            'NAN as the only value' => [[NAN], []],
            'only the first NAN' => [[NAN, 1, NAN], [1, NAN]],
        ];
    }

    #[DataProvider('removeNanProvider')]
    public function testRemoveByValueRemovesNan(array $values, array $expected): void
    {
        $list = DoublyLinkedList::of($values);

        $list->removeByValue(NAN);

        $this->assertSame(count($expected), $list->getLength());
        $this->assertTrue(DoublyLinkedList::of($expected)->equals($list), 'the first NAN is removed');
    }

    public function testInsertBeforeAndAfterANanTarget(): void
    {
        $list = DoublyLinkedList::of([1, NAN, 3]);

        $list->insertBefore(NAN, 'before')->insertAfter(NAN, 'after');

        $this->assertSame(1, $list->get(0));
        $this->assertSame('before', $list->get(1));
        $this->assertNan($list->get(2));
        $this->assertSame('after', $list->get(3));
        $this->assertSame(3, $list->get(4));
    }

    public function testListsHoldingNanAreEqual(): void
    {
        $list = DoublyLinkedList::of([1, NAN, 3]);

        $this->assertTrue($list->equals(clone $list), 'a list equals its own copy');
        $this->assertTrue($list->equals(\Zack\PhpDsAlgo\DataStructure\LinkedList\Doubly\DoublyLinkedList::of([1, NAN, 3])));
        $this->assertTrue($list->equals(\Zack\PhpDsAlgo\DataStructure\LinkedList\Single\SingleLinkedList::of([1, NAN, 3])));
        $this->assertTrue($list->equals(\Zack\PhpDsAlgo\DataStructure\LinkedList\Single\CircularLinkedList::of([1, NAN, 3])));
        $this->assertTrue($list->equals(\Zack\PhpDsAlgo\DataStructure\LinkedList\Doubly\DoublyLinkedList::of([1, NAN, 3])));
        $this->assertFalse($list->equals(DoublyLinkedList::of([1, NAN, 4])));
        $this->assertFalse($list->equals(DoublyLinkedList::of([1, 2, 3])), 'NAN equals only NAN');
    }

    /**
     * Apart from NAN, the comparison is still strict ===.
     *
     * @return array<string, array{mixed, mixed}>
     */
    public static function strictMismatchProvider(): array
    {
        return [
            "'1' vs 1" => ['1', 1],
            'null vs 0' => [null, 0],
            'false vs 0' => [false, 0],
            "'' vs null" => ['', null],
            '1.0 vs 1' => [1.0, 1],
            'NAN vs 0' => [NAN, 0],
            "NAN vs 'NAN'" => [NAN, 'NAN'],
            'two equal objects that are not the same instance' => [new \ArrayObject([1]), new \ArrayObject([1])],
            'an array holding NAN (only top-level NAN is special)' => [[NAN], [NAN]],
        ];
    }

    #[DataProvider('strictMismatchProvider')]
    public function testLookupsStayStrictApartFromNan(mixed $stored, mixed $searched): void
    {
        $list = DoublyLinkedList::of([$stored]);

        $this->assertFalse($list->contains($searched));
        $this->assertSame(-1, $list->indexOf($searched));
        $this->assertFalse($list->equals(DoublyLinkedList::of([$searched])));
        try {
            $list->removeByValue($searched);
            $this->fail('removeByValue() should not match');
        } catch (InvalidArgumentException $e) {
            $this->assertSame(ErrorMessages::NO_NODE_WITH_THIS_VALUE, $e->getMessage());
        }
        $this->assertSame(1, $list->getLength());
    }

    public function testTheSameObjectInstanceIsFound(): void
    {
        $object = new \ArrayObject([1]);
        $list = DoublyLinkedList::of([1, $object]);

        $this->assertTrue($list->contains($object));
        $this->assertSame(1, $list->indexOf($object));
        $list->removeByValue($object);
        $this->assertSame([1], $list->toArray());
    }

    public function testEqualsComparesValuesAcrossListTypes(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->assertTrue($list->equals(\Zack\PhpDsAlgo\DataStructure\LinkedList\Single\SingleLinkedList::of([1, 2, 3])));
        $this->assertTrue($list->equals(\Zack\PhpDsAlgo\DataStructure\LinkedList\Single\CircularLinkedList::of([1, 2, 3])));
        $this->assertFalse($list->equals(\Zack\PhpDsAlgo\DataStructure\LinkedList\Single\SingleLinkedList::of([1, 2])));
    }

    public function testEqualsDoesNotChangeEitherList(): void
    {
        $a = DoublyLinkedList::of([1, 2, 3]);
        $b = DoublyLinkedList::of([1, 2, 3]);

        $a->equals($b);

        $this->assertListStructure($a, [1, 2, 3]);
        $this->assertListStructure($b, [1, 2, 3]);
    }

    // Freeing nodes

    public function testClearDetachesEveryRemovedNode(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);
        $nodes = [$this->nodeAt($list, 0), $this->nodeAt($list, 1), $this->nodeAt($list, 2)];

        $list->clear();

        foreach ($nodes as $i => $node) {
            $this->assertNull($node->getNext(), "removed node $i: next");
            $this->assertNull($node->getPrevious(), "removed node $i: previous");
        }
        $this->assertListStructure($list, []);
    }

    public function testClearAndKeepHeadDetachesEveryRemovedNode(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);
        $nodes = [1 => $this->nodeAt($list, 1), 2 => $this->nodeAt($list, 2)];

        $list->clearAndKeepHead();

        foreach ($nodes as $i => $node) {
            $this->assertNull($node->getNext(), "removed node $i: next");
            $this->assertNull($node->getPrevious(), "removed node $i: previous");
        }
        $this->assertListStructure($list, [1]);
    }

    /**
     * Walks forward from the head and backward from getTail() and checks both
     * directions hold exactly $expected: head has no previous, tail has no
     * next, and every node's next->previous is the node itself.
     */
    private function assertListStructure(DoublyLinkedList $list, array $expected, string $message = ''): void
    {
        $this->assertSame(count($expected), $list->getLength(), "$message: getLength()");

        $forward = [];
        $node = $this->headNode($list);
        $last = null;
        for ($steps = 0; $node !== null && $steps <= count($expected); $steps++) {
            $forward[] = $node->getValue();
            if ($node->getNext() !== null) {
                $this->assertSame($node, $node->getNext()->getPrevious(), "$message: next->previous at index $steps");
            }
            $last = $node;
            $node = $node->getNext();
        }
        $this->assertSame($expected, $forward, "$message: values reached from the head");
        foreach ($expected as $i => $value) {
            $this->assertSame($value, $list->get($i), "$message: get($i)");
        }
        $this->assertNull($node, "$message: the chain must end after the last node");

        if ($expected === []) {
            $this->assertSame([], $list->toArray(), "$message: empty list has no head");

            return;
        }

        $this->assertNull($this->headNode($list)->getPrevious(), "$message: head->previous must be null");
        $this->assertSame($last->getValue(), $list->getTail(), "$message: getTail()");
        $this->assertSame($expected, $list->toArray(), "$message: toArray()");

        $backward = [];
        $node = $last;
        for ($steps = 0; $node !== null && $steps <= count($expected); $steps++) {
            $backward[] = $node->getValue();
            $node = $node->getPrevious();
        }
        $this->assertSame(array_reverse($expected), $backward, "$message: values reached backward from the tail");
    }

    /**
     * The head node, or null for an empty list. No public method returns a
     * node (get(), getTail(), toArray() and foreach all give values), so the
     * tests read the private `head` property with reflection. This keeps the
     * nodes sealed in the library while the structure checks can still walk
     * the links.
     */
    private function headNode(DoublyLinkedList $list): ?DoublyLinkedListNode
    {
        return (new \ReflectionProperty($list, 'head'))->getValue($list);
    }

    /**
     * The node at $index, reached by following getNext() from the head.
     */
    private function nodeAt(DoublyLinkedList $list, int $index): DoublyLinkedListNode
    {
        $node = $this->headNode($list);
        for ($i = 0; $i < $index && $node !== null; $i++) {
            $node = $node->getNext();
        }
        if ($node === null || $index < 0 || $index >= $list->getLength()) {
            $this->fail("no node at index $index");
        }

        return $node;
    }
}
