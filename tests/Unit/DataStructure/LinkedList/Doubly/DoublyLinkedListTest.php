<?php

namespace Tests\Unit\DataStructure\LinkedList\Doubly;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Zack\PhpDsAlgo\Constants\ErrorMessages;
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

    public function testClearThrowsWhenListAlreadyEmpty(): void
    {
        $list = DoublyLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_IS_EMPTY);

        $list->clear();
    }



    public function testClearAndKeepHeadKeepsOnlyFirstValue(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->clearAndKeepHead();

        $this->assertSame(1, $result->getLength());
        $this->assertSame([1], $result->toArray());
    }

    public function testClearAndKeepHeadThrowsWhenListEmpty(): void
    {
        $list = DoublyLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_IS_EMPTY);

        $list->clearAndKeepHead();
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

    public function testGetThrowsWhenListEmpty(): void
    {
        $list = DoublyLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::INDEX_OUT_OF_BOUND);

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

    public function testContainsThrowsWhenValueNotFound(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::NO_NODE_WITH_THIS_VALUE);

        $list->contains(99);
    }

    public function testContainsThrowsWhenListEmpty(): void
    {
        $list = DoublyLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_IS_EMPTY);

        $list->contains(1);
    }

    public function testIndexOfReturnsMatchingIndex(): void
    {
        $list = DoublyLinkedList::of([10, 20, 30]);

        $this->assertSame(2, $list->indexOf(30));
    }

    public function testIndexOfThrowsWhenValueNotFound(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::NO_NODE_WITH_THIS_VALUE);

        $list->indexOf(99);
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

    public function testReverseThrowsWhenListEmpty(): void
    {
        $list = DoublyLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_IS_EMPTY);

        $list->reverse();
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
