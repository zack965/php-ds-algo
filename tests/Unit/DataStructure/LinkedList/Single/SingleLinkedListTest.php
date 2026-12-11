<?php

namespace Tests\Unit\DataStructure\LinkedList\Single;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Zack\PhpDsAlgo\Constants\ErrorMessages;
use Zack\PhpDsAlgo\DataStructure\LinkedList\Single\SingleLinkedList;
use Zack\PhpDsAlgo\DataStructure\LinkedList\Single\SingleLinkedListNode;

class SingleLinkedListTest extends TestCase
{
    // --- Factories ---

    public function testEmptyCreatesEmptyList(): void
    {
        $list = SingleLinkedList::empty();

        $this->assertSame(0, $list->getLength());
        $this->assertSame([], $list->toArray());
        $this->assertSame([], $list->toArrayValues());
    }

    public function testOfCreatesListFromValues(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $this->assertSame(3, $list->getLength());
        $this->assertSame([1, 2, 3], $list->toArrayValues());
    }

    public function testOfWithEmptyArrayReturnsEmptyList(): void
    {
        $list = SingleLinkedList::of([]);

        $this->assertSame(0, $list->getLength());
        $this->assertSame([], $list->toArray());
    }

    public function testFromNodesLinksNodesTogether(): void
    {
        $nodes = [
            new SingleLinkedListNode(1),
            new SingleLinkedListNode(2),
            new SingleLinkedListNode(3),
        ];

        $list = SingleLinkedList::fromNodes($nodes);

        $this->assertSame(3, $list->getLength());
        $this->assertSame([1, 2, 3], $list->toArrayValues());
    }

    public function testFromNodesWithEmptyArrayReturnsEmptyList(): void
    {
        $list = SingleLinkedList::fromNodes([]);

        $this->assertSame(0, $list->getLength());
        $this->assertSame([], $list->toArray());
    }

    public function testFromNodesRejectsNonNodeElements(): void
    {
        $this->expectException(InvalidArgumentException::class);

        SingleLinkedList::fromNodes([new SingleLinkedListNode(1), 'not-a-node']);
    }

    public function testOfObjectsIsAliasForFromNodes(): void
    {
        $nodes = [new SingleLinkedListNode(1), new SingleLinkedListNode(2)];

        $list = SingleLinkedList::ofObjects($nodes);

        $this->assertSame([1, 2], $list->toArrayValues());
    }

    public function testFromIterableBuildsListFromGenerator(): void
    {
        $generator = (function () {
            yield 1;
            yield 2;
            yield 3;
        })();

        $list = SingleLinkedList::fromIterable($generator);

        $this->assertSame(3, $list->getLength());
        $this->assertSame([1, 2, 3], $list->toArrayValues());
    }

    public function testFromIterableWithEmptyIterableReturnsEmptyList(): void
    {
        $list = SingleLinkedList::fromIterable([]);

        $this->assertSame(0, $list->getLength());
        $this->assertSame([], $list->toArray());
    }

    // --- Iteration ---

    public function testIteratesOverNodesInOrder(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $values = [];
        foreach ($list as $node) {
            $values[] = $node->getValue();
        }

        $this->assertSame([1, 2, 3], $values);
    }

    // --- Insertion: prepend / append / insert ---

    public function testPrependAddsValueToFront(): void
    {
        $list = SingleLinkedList::of([2, 3]);

        $result = $list->prepend(1);

        $this->assertSame([1, 2, 3], $result->toArrayValues());
        $this->assertSame(3, $result->getLength());
    }

    public function testPrependChangesListInPlace(): void
    {
        $list = SingleLinkedList::of([2, 3]);

        $result = $list->prepend(1);

        $this->assertSame($list, $result);
        $this->assertSame([1, 2, 3], $list->toArrayValues());
        $this->assertSame(3, $list->getLength());
    }

    public function testAppendAddsValueToEnd(): void
    {
        $list = SingleLinkedList::of([1, 2]);

        $result = $list->append(3);

        $this->assertSame([1, 2, 3], $result->toArrayValues());
        $this->assertSame(3, $result->getLength());
    }

    public function testAppendOnEmptyListCreatesSingleNodeList(): void
    {
        $list = SingleLinkedList::empty();

        $result = $list->append(1);

        $this->assertSame([1], $result->toArrayValues());
        $this->assertSame(1, $result->getLength());
    }

    public function testAppendChangesListInPlace(): void
    {
        $list = SingleLinkedList::of([1, 2]);

        $result = $list->append(3);

        $this->assertSame($list, $result);
        $this->assertSame([1, 2, 3], $list->toArrayValues());
        $this->assertSame(3, $list->getLength());
    }

    public function testInsertAtStartBehavesLikePrepend(): void
    {
        $list = SingleLinkedList::of([2, 3]);

        $result = $list->insert(1, 0);

        $this->assertSame([1, 2, 3], $result->toArrayValues());
    }

    public function testInsertAtEndBehavesLikeAppend(): void
    {
        $list = SingleLinkedList::of([1, 2]);
        // data : 1 , 2

        $result = $list->insert(3, 2);

        $this->assertSame([1, 2, 3], $result->toArrayValues());
    }

    public function testInsertInMiddle(): void
    {
        $list = SingleLinkedList::of([1, 3]);

        $result = $list->insert(2, 1);

        $this->assertSame([1, 2, 3], $result->toArrayValues());
        $this->assertSame(3, $result->getLength());
    }

    public function testInsertChangesListInPlace(): void
    {
        $list = SingleLinkedList::of([1, 3]);

        $result = $list->insert(2, 1);

        $this->assertSame($list, $result);
        $this->assertSame([1, 2, 3], $list->toArrayValues());
        $this->assertSame(3, $list->getLength());
    }

    public function testInsertThrowsWhenIndexNegative(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::INDEX_OUT_OF_BOUND);

        $list->insert(99, -1);
    }

    public function testInsertThrowsWhenIndexGreaterThanLength(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::INDEX_OUT_OF_BOUND);

        $list->insert(99, 4);
    }

    // --- insertBeforeNode / insertAfterNode ---

    public function testInsertBeforeNodeInsertsValueImmediatelyBeforeTarget(): void
    {
        $list = SingleLinkedList::of([1, 2, 3, 4]);

        $result = $list->insertBeforeNode(3, 99);

        $this->assertSame([1, 2, 99, 3, 4], $result->toArrayValues());
        $this->assertSame(5, $result->getLength());
    }

    public function testInsertBeforeNodeAtHeadPrependsValue(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->insertBeforeNode(1, 0);

        $this->assertSame([0, 1, 2, 3], $result->toArrayValues());
    }

    public function testInsertBeforeNodeChangesListInPlace(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->insertBeforeNode(2, 99);

        $this->assertSame($list, $result);
        $this->assertSame([1, 99, 2, 3], $list->toArrayValues());
        $this->assertSame(4, $list->getLength());
    }

    public function testInsertBeforeNodeThrowsWhenTargetNotFound(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::NO_NODE_WITH_THIS_VALUE);

        $list->insertBeforeNode(99, 0);
    }

    public function testInsertAfterNodeInsertsValueImmediatelyAfterTarget(): void
    {
        $list = SingleLinkedList::of([1, 2, 3, 4]);

        $result = $list->insertAfterNode(2, 99);

        $this->assertSame([1, 2, 99, 3, 4], $result->toArrayValues());
        $this->assertSame(5, $result->getLength());
    }

    public function testInsertAfterNodeAtTailAppendsValue(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->insertAfterNode(3, 99);

        $this->assertSame([1, 2, 3, 99], $result->toArrayValues());
    }

    public function testInsertAfterNodeChangesListInPlace(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->insertAfterNode(2, 99);

        $this->assertSame($list, $result);
        $this->assertSame([1, 2, 99, 3], $list->toArrayValues());
        $this->assertSame(4, $list->getLength());
    }

    public function testInsertAfterNodeThrowsWhenTargetNotFound(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::NO_NODE_WITH_THIS_VALUE);

        $list->insertAfterNode(99, 0);
    }

    // --- Removal ---

    public function testRemoveByValueRemovesHeadValue(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->removeByValue(1);

        $this->assertSame([2, 3], $result->toArrayValues());
        $this->assertSame(2, $result->getLength());
    }

    public function testRemoveByValueRemovesMiddleValue(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->removeByValue(2);

        $this->assertSame([1, 3], $result->toArrayValues());
    }

    public function testRemoveByValueChangesListInPlace(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->removeByValue(2);

        $this->assertSame($list, $result);
        $this->assertSame([1, 3], $list->toArrayValues());
        $this->assertSame(2, $list->getLength());
    }

    public function testRemoveByValueThrowsWhenValueNotFound(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::NO_NODE_WITH_THIS_VALUE);

        $list->removeByValue(99);
    }

    public function testRemoveByValueThrowsWhenListEmpty(): void
    {
        $list = SingleLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_IS_EMPTY);

        $list->removeByValue(1);
    }

    public function testClearEmptiesTheList(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->clear();

        $this->assertSame(0, $result->getLength());
        $this->assertSame([], $result->toArray());
    }

    public function testClearThrowsWhenListAlreadyEmpty(): void
    {
        $list = SingleLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_IS_EMPTY);

        $list->clear();
    }

    public function testClearAndKeepHeadKeepsOnlyFirstValue(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->clearAndKeepHead();

        $this->assertSame(1, $result->getLength());
        $this->assertSame([1], $result->toArrayValues());
    }

    public function testClearAndKeepHeadThrowsWhenListEmpty(): void
    {
        $list = SingleLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_IS_EMPTY);

        $list->clearAndKeepHead();
    }

    public function testRemoveAtRemovesHead(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->removeAt(0);

        $this->assertSame([2, 3], $result->toArrayValues());
    }

    public function testRemoveAtRemovesMiddleElement(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->removeAt(1);

        $this->assertSame([1, 3], $result->toArrayValues());
        $this->assertSame(2, $result->getLength());
    }

    public function testRemoveAtRemovesLastElement(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->removeAt(2);

        $this->assertSame([1, 2], $result->toArrayValues());
    }

    public function testRemoveAtChangesListInPlace(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->removeAt(1);

        $this->assertSame($list, $result);
        $this->assertSame([1, 3], $list->toArrayValues());
        $this->assertSame(2, $list->getLength());
    }

    public function testRemoveAtThrowsForNegativeIndex(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::INDEX_OUT_OF_BOUND);

        $list->removeAt(-1);
    }

    public function testRemoveAtThrowsForIndexEqualToLength(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::INDEX_OUT_OF_BOUND);

        $list->removeAt(3);
    }

    public function testRemoveHeadDropsFirstValue(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->removeHead();

        $this->assertSame([2, 3], $result->toArrayValues());
        $this->assertSame(2, $result->getLength());
    }

    public function testRemoveHeadThrowsWhenListEmpty(): void
    {
        $list = SingleLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_IS_EMPTY);

        $list->removeHead();
    }

    public function testRemoveTailDropsLastValue(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->removeTail();

        $this->assertSame([1, 2], $result->toArrayValues());
        $this->assertSame(2, $result->getLength());
    }

    public function testRemoveTailOnSingleElementListReturnsEmptyList(): void
    {
        $list = SingleLinkedList::of([1]);

        $result = $list->removeTail();

        $this->assertSame(0, $result->getLength());
        $this->assertSame([], $result->toArray());
    }

    public function testRemoveTailChangesListInPlace(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->removeTail();

        $this->assertSame($list, $result);
        $this->assertSame([1, 2], $list->toArrayValues());
        $this->assertSame(2, $list->getLength());
    }

    public function testRemoveTailThrowsWhenListEmpty(): void
    {
        $list = SingleLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_IS_EMPTY);

        $list->removeTail();
    }

    // --- Access ---

    public function testGetReturnsValueAtIndex(): void
    {
        $list = SingleLinkedList::of([10, 20, 30]);

        $this->assertSame(10, $list->get(0));
        $this->assertSame(20, $list->get(1));
        $this->assertSame(30, $list->get(2));
    }

    public function testGetReturnsValueNotNode(): void
    {
        $list = SingleLinkedList::of(['a', 'b']);

        $this->assertNotInstanceOf(SingleLinkedListNode::class, $list->get(0));
        $this->assertSame('a', $list->get(0));
    }

    public function testGetReturnsStoredNullValue(): void
    {
        $list = SingleLinkedList::of([1, null, 3]);

        $this->assertNull($list->get(1));
    }

    public function testGetReturnsSameObjectInstance(): void
    {
        $object = new \stdClass();
        $list = SingleLinkedList::of([1, $object]);

        $this->assertSame($object, $list->get(1));
    }

    public function testGetReflectsInPlaceChanges(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $list->prepend(0)->removeTail();

        $this->assertSame(0, $list->get(0));
        $this->assertSame(2, $list->get(2));
    }

    public function testGetThrowsWhenListEmpty(): void
    {
        $list = SingleLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::INDEX_OUT_OF_BOUND);

        $list->get(0);
    }

    public function testGetThrowsForNegativeIndex(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::INDEX_OUT_OF_BOUND);

        $list->get(-1);
    }

    public function testGetThrowsForIndexOutOfBounds(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::INDEX_OUT_OF_BOUND);

        $list->get(3);
    }

    public function testGetTailReturnsLastNode(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $this->assertSame(3, $list->getTail()->getValue());
    }

    public function testGetTailThrowsWhenListEmpty(): void
    {
        $list = SingleLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_IS_EMPTY);

        $list->getTail();
    }

    public function testContainsReturnsMatchingNode(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $this->assertSame(2, $list->contains(2)->getValue());
    }

    public function testContainsThrowsWhenValueNotFound(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::NO_NODE_WITH_THIS_VALUE);

        $list->contains(99);
    }

    public function testContainsThrowsWhenListEmpty(): void
    {
        $list = SingleLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_IS_EMPTY);

        $list->contains(1);
    }

    public function testIndexOfReturnsMatchingIndex(): void
    {
        $list = SingleLinkedList::of([10, 20, 30]);

        $this->assertSame(2, $list->indexOf(30));
    }

    public function testIndexOfThrowsWhenValueNotFound(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::NO_NODE_WITH_THIS_VALUE);

        $list->indexOf(99);
    }

    public function testIndexOfThrowsWhenListEmpty(): void
    {
        $list = SingleLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_IS_EMPTY);

        $list->indexOf(1);
    }

    // --- Transformations ---

    public function testReverseFlipsOrderOfValues(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->reverse();

        $this->assertSame([3, 2, 1], $result->toArrayValues());
        $this->assertSame(3, $result->getLength());
    }

    public function testReverseThrowsWhenListEmpty(): void
    {
        $list = SingleLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_IS_EMPTY);

        $list->reverse();
    }

    public function testToArrayReturnsNodesInOrder(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $nodes = $list->toArray();

        $this->assertCount(3, $nodes);
        $this->assertContainsOnlyInstancesOf(SingleLinkedListNode::class, $nodes);
        $this->assertSame([1, 2, 3], array_map(fn($node) => $node->getValue(), $nodes));
    }

    public function testToArrayOnEmptyListReturnsEmptyArray(): void
    {
        $list = SingleLinkedList::empty();

        $this->assertSame([], $list->toArray());
    }

    public function testToArrayValuesOnEmptyListReturnsEmptyArray(): void
    {
        $list = SingleLinkedList::empty();

        $this->assertSame([], $list->toArrayValues());
    }

    // --- Functional ---

    public function testMapTransformsEachValue(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->map(fn($value) => $value * 2);

        $this->assertSame([2, 4, 6], $result->toArrayValues());
    }

    public function testMapOnEmptyListReturnsEmptyList(): void
    {
        $list = SingleLinkedList::empty();

        $result = $list->map(fn($value) => $value * 2);

        $this->assertSame(0, $result->getLength());
    }

    public function testFilterKeepsOnlyMatchingValues(): void
    {
        $list = SingleLinkedList::of([1, 2, 3, 4, 5]);

        $result = $list->filter(fn($value) => $value % 2 === 0);

        $this->assertSame([2, 4], $result->toArrayValues());
    }

    public function testFilterOnEmptyListReturnsEmptyList(): void
    {
        $list = SingleLinkedList::empty();

        $result = $list->filter(fn($value) => true);

        $this->assertSame(0, $result->getLength());
    }

    public function testReduceAccumulatesOverValues(): void
    {
        $list = SingleLinkedList::of([1, 2, 3, 4]);

        $sum = $list->reduce(fn($carry, $value) => $carry + $value, 0);

        $this->assertSame(10, $sum);
    }

    public function testReduceOnEmptyListReturnsInitialValue(): void
    {
        $list = SingleLinkedList::empty();

        $result = $list->reduce(fn($carry, $value) => $carry + $value, 42);

        $this->assertSame(42, $result);
    }

    // --- Mutable behavior ---

    public function testRemoveHeadChangesListInPlace(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->removeHead();

        $this->assertSame($list, $result);
        $this->assertSame([2, 3], $list->toArrayValues());
        $this->assertSame(2, $list->getLength());
    }

    public function testClearChangesListInPlace(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->clear();

        $this->assertSame($list, $result);
        $this->assertSame([], $list->toArrayValues());
        $this->assertSame(0, $list->getLength());
        $this->assertSame([], $list->toArray());
    }

    public function testClearAndKeepHeadChangesListInPlace(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->clearAndKeepHead();

        $this->assertSame($list, $result);
        $this->assertSame([1], $list->toArrayValues());
        $this->assertSame(1, $list->getLength());
    }

    public function testReverseChangesListInPlace(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->reverse();

        $this->assertSame($list, $result);
        $this->assertSame([3, 2, 1], $list->toArrayValues());
        $this->assertSame(3, $list->getLength());
    }

    public function testReverseTwiceRestoresOrder(): void
    {
        $list = SingleLinkedList::of([1, 2, 3, 4]);

        $list->reverse()->reverse();

        $this->assertSame([1, 2, 3, 4], $list->toArrayValues());
    }

    public function testReverseSingleElementList(): void
    {
        $list = SingleLinkedList::of([1]);

        $list->reverse();

        $this->assertSame([1], $list->toArrayValues());
        $this->assertSame(1, $list->getLength());
    }

    public function testMutatingMethodsCanBeChained(): void
    {
        $list = SingleLinkedList::empty();

        $result = $list
            ->append(2)
            ->prepend(1)
            ->append(4)
            ->insert(3, 2)
            ->insertAfterNode(4, 5)
            ->insertBeforeNode(1, 0)
            ->removeByValue(5)
            ->removeAt(0)
            ->removeTail()
            ->append(9)
            ->removeHead();

        $this->assertSame($list, $result);
        $this->assertSame([2, 3, 9], $list->toArrayValues());
        $this->assertSame(3, $list->getLength());
    }

    public function testMapReturnsNewListAndKeepsOriginal(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);

        $result = $list->map(fn($value) => $value * 2);

        $this->assertNotSame($list, $result);
        $this->assertSame([1, 2, 3], $list->toArrayValues());
        $this->assertSame([2, 4, 6], $result->toArrayValues());
    }

    public function testFilterReturnsNewListAndKeepsOriginal(): void
    {
        $list = SingleLinkedList::of([1, 2, 3, 4]);

        $result = $list->filter(fn($value) => $value % 2 === 0);

        $this->assertNotSame($list, $result);
        $this->assertSame([1, 2, 3, 4], $list->toArrayValues());
        $this->assertSame([2, 4], $result->toArrayValues());
    }

    public function testMappedListIsIndependentOfOriginal(): void
    {
        $list = SingleLinkedList::of([1, 2, 3]);
        $copy = $list->map(fn($value) => $value);

        $list->append(4)->removeHead();

        $this->assertSame([1, 2, 3], $copy->toArrayValues());
        $this->assertSame([2, 3, 4], $list->toArrayValues());
    }

    public function testStructureStaysValidAfterEveryOperation(): void
    {
        $list = SingleLinkedList::empty();
        $expected = [];
        $this->assertListStructure($list, $expected);

        $steps = [
            [fn($l) => $l->append(1), fn(&$e) => $e[] = 1],
            [fn($l) => $l->prepend(0), fn(&$e) => array_unshift($e, 0)],
            [fn($l) => $l->append(3), fn(&$e) => $e[] = 3],
            [fn($l) => $l->insert(2, 2), fn(&$e) => array_splice($e, 2, 0, [2])],
            [fn($l) => $l->insert(4, 4), fn(&$e) => $e[] = 4],
            [fn($l) => $l->insertBeforeNode(3, 9), fn(&$e) => array_splice($e, 3, 0, [9])],
            [fn($l) => $l->insertAfterNode(4, 8), fn(&$e) => $e[] = 8],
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

    /**
     * Walks the nodes from the head and checks they hold exactly $expected,
     * that the chain ends (no cycle, no extra nodes), that getLength() matches
     * and that getTail() is the last node.
     */
    private function assertListStructure(SingleLinkedList $list, array $expected, string $message = ''): void
    {
        $values = [];
        $node = $this->headNode($list);
        $last = null;
        for ($steps = 0; $node !== null && $steps <= count($expected); $steps++) {
            $values[] = $node->getValue();
            $last = $node;
            $node = $node->getNext();
        }

        $this->assertSame($expected, $values, "$message: values reached from the head");
        foreach ($expected as $i => $value) {
            $this->assertSame($value, $list->get($i), "$message: get($i)");
        }
        $this->assertNull($node, "$message: the chain must end after the last node");
        $this->assertSame(count($expected), $list->getLength(), "$message: getLength()");
        if ($expected !== []) {
            $this->assertSame($last, $list->getTail(), "$message: getTail()");
        }
    }

    /**
     * The head node, or null for an empty list. get() returns values, so the
     * node is taken from the first item foreach yields (stops after one item,
     * so it is safe even if the chain were broken).
     */
    private function headNode(SingleLinkedList $list): ?SingleLinkedListNode
    {
        foreach ($list as $node) {
            return $node;
        }

        return null;
    }
}
