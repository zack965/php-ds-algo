<?php

namespace Tests\Unit\DataStructure\LinkedList\Doubly;

use InvalidArgumentException;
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
        $this->assertSame([], $list->toArrayValues());
    }

    public function testOfCreatesListFromValues(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->assertSame(3, $list->getLength());
        $this->assertSame([1, 2, 3], $list->toArrayValues());
    }


    public function testOfWithEmptyArrayReturnsEmptyList(): void
    {
        $list = DoublyLinkedList::of([]);

        $this->assertSame(0, $list->getLength());
        $this->assertSame([], $list->toArray());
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
        $this->assertSame([1, 2, 3], $list->toArrayValues());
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

        DoublyLinkedList::fromNodes([new DoublyLinkedListNode(1), 'not-a-node']);
    }

    public function testOfObjectsIsAliasForFromNodes(): void
    {
        $nodes = [new DoublyLinkedListNode(1), new DoublyLinkedListNode(2)];

        $list = DoublyLinkedList::ofObjects($nodes);

        $this->assertSame([1, 2], $list->toArrayValues());
    }


    public function testFromIterableBuildsListFromValues(): void
    {
        $list = DoublyLinkedList::fromIterable([1, 2, 3]);

        $this->assertSame(3, $list->getLength());
        $this->assertSame([1, 2, 3], $list->toArrayValues());
    }

    public function testFromIterableWithEmptyIterableReturnsEmptyList(): void
    {
        $list = DoublyLinkedList::fromIterable([]);

        $this->assertSame(0, $list->getLength());
        $this->assertSame([], $list->toArray());
    }


    // --- Iteration ---

    public function testIteratesOverNodesInOrder(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $values = [];
        foreach ($list as $node) {
            $values[] = $node->getValue();
        }

        $this->assertSame([1, 2, 3], $values);
    }

    // --- Insertion: prepend / append / insert ---

    public function testPrependAddsValueToFront(): void
    {
        $list = DoublyLinkedList::of([2, 3]);

        $result = $list->prepend(1);

        $this->assertSame([1, 2, 3], $result->toArrayValues());
        $this->assertSame(3, $result->getLength());
    }


    public function testPrependOnEmptyListCreatesSingleNodeList(): void
    {
        $list = DoublyLinkedList::empty();

        $result = $list->prepend(1);

        $this->assertSame([1], $result->toArrayValues());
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
        $this->assertSame([1, 2, 3], $list->toArrayValues());
        $this->assertSame(3, $list->getLength());
    }

    public function testAppendAddsValueToEnd(): void
    {
        $list = DoublyLinkedList::of([1, 2]);

        $result = $list->append(3);

        $this->assertSame([1, 2, 3], $result->toArrayValues());
        $this->assertSame(3, $result->getLength());
    }

    public function testAppendOnEmptyListCreatesSingleNodeList(): void
    {
        $list = DoublyLinkedList::empty();

        $result = $list->append(1);

        $this->assertSame([1], $result->toArrayValues());
        $this->assertSame(1, $result->getLength());
    }

    public function testAppendSetsPreviousPointerOnNewTail(): void
    {
        $list = DoublyLinkedList::of([1, 2]);

        $result = $list->append(3);

        $tail = $result->getTail();
        $this->assertSame(3, $tail->getValue());
        $this->assertSame(2, $tail->getPrevious()->getValue());
    }

    public function testAppendChangesListInPlace(): void
    {
        $list = DoublyLinkedList::of([1, 2]);

        $result = $list->append(3);

        $this->assertSame($list, $result);
        $this->assertSame([1, 2, 3], $list->toArrayValues());
        $this->assertSame(3, $list->getLength());
    }

    public function testInsertAtStartBehavesLikePrepend(): void
    {
        $list = DoublyLinkedList::of([2, 3]);

        $result = $list->insert(1, 0);

        $this->assertSame([1, 2, 3], $result->toArrayValues());
    }

    public function testInsertAtEndBehavesLikeAppend(): void
    {
        $list = DoublyLinkedList::of([1, 2]);

        $result = $list->insert(3, 2);

        $this->assertSame([1, 2, 3], $result->toArrayValues());
    }

    public function testInsertInMiddle(): void
    {
        $list = DoublyLinkedList::of([1, 3]);

        $result = $list->insert(2, 1);

        $this->assertSame([1, 2, 3], $result->toArrayValues());
        $this->assertSame(3, $result->getLength());
    }


    public function testInsertInMiddleLinksPreviousPointerOfInsertedNode(): void
    {
        $list = DoublyLinkedList::of([1, 3]);

        $result = $list->insert(2, 1);

        $middle = $result->toArray()[1];
        $this->assertSame(1, $middle->getPrevious()->getValue());
    }

    public function testInsertChangesListInPlace(): void
    {
        $list = DoublyLinkedList::of([1, 3]);

        $result = $list->insert(2, 1);

        $this->assertSame($list, $result);
        $this->assertSame([1, 2, 3], $list->toArrayValues());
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

    // --- insertBeforeNode / insertAfterNode ---

    public function testInsertBeforeNodeInsertsValueImmediatelyBeforeTarget(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3, 4]);

        $result = $list->insertBeforeNode(3, 99);

        $this->assertSame([1, 2, 99, 3, 4], $result->toArrayValues());
        $this->assertSame(5, $result->getLength());
    }

    public function testInsertBeforeNodeAtHeadPrependsValue(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->insertBeforeNode(1, 0);

        $this->assertSame([0, 1, 2, 3], $result->toArrayValues());
    }

    public function testInsertBeforeNodeChangesListInPlace(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->insertBeforeNode(2, 99);

        $this->assertSame($list, $result);
        $this->assertSame([1, 99, 2, 3], $list->toArrayValues());
        $this->assertSame(4, $list->getLength());
    }

    public function testInsertBeforeNodeThrowsWhenTargetNotFound(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::NO_NODE_WITH_THIS_VALUE);

        $list->insertBeforeNode(99, 0);
    }

    public function testInsertAfterNodeInsertsValueImmediatelyAfterTarget(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3, 4]);

        $result = $list->insertAfterNode(2, 99);

        $this->assertSame([1, 2, 99, 3, 4], $result->toArrayValues());
        $this->assertSame(5, $result->getLength());
    }

    public function testInsertAfterNodeAtTailAppendsValue(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->insertAfterNode(3, 99);

        $this->assertSame([1, 2, 3, 99], $result->toArrayValues());
    }

    public function testInsertAfterNodeChangesListInPlace(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->insertAfterNode(2, 99);

        $this->assertSame($list, $result);
        $this->assertSame([1, 2, 99, 3], $list->toArrayValues());
        $this->assertSame(4, $list->getLength());
    }

    public function testInsertAfterNodeThrowsWhenTargetNotFound(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::NO_NODE_WITH_THIS_VALUE);

        $list->insertAfterNode(99, 0);
    }

    // --- Removal ---

    public function testRemoveByValueRemovesHeadValue(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->removeByValue(1);

        $this->assertSame([2, 3], $result->toArrayValues());
        $this->assertSame(2, $result->getLength());
    }

    public function testRemoveByValueRemovesMiddleValue(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->removeByValue(2);

        $this->assertSame([1, 3], $result->toArrayValues());
    }



    public function testRemoveByValueRemovesTailValue(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->removeByValue(3);

        $this->assertSame([1, 2], $result->toArrayValues());
    }

    public function testRemoveByValueChangesListInPlace(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->removeByValue(2);

        $this->assertSame($list, $result);
        $this->assertSame([1, 3], $list->toArrayValues());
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
        $this->assertSame([1], $result->toArrayValues());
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

        $this->assertSame([2, 3], $result->toArrayValues());
    }

    public function testRemoveAtRemovesMiddleElement(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->removeAt(1);

        $this->assertSame([1, 3], $result->toArrayValues());
        $this->assertSame(2, $result->getLength());
    }

    public function testRemoveAtRemovesLastElement(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->removeAt(2);

        $this->assertSame([1, 2], $result->toArrayValues());
    }

    public function testRemoveAtChangesListInPlace(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->removeAt(1);

        $this->assertSame($list, $result);
        $this->assertSame([1, 3], $list->toArrayValues());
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

        $this->assertSame([2, 3], $result->toArrayValues());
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

        $this->assertSame([1, 2], $result->toArrayValues());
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
        $this->assertSame([1, 2], $list->toArrayValues());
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

    public function testGetTailReturnsLastNode(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->assertSame(3, $list->getTail()->getValue());
    }

    public function testGetTailThrowsWhenListEmpty(): void
    {
        $list = DoublyLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_IS_EMPTY);

        $list->getTail();
    }

    public function testContainsReturnsMatchingNode(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $this->assertSame(2, $list->contains(2)->getValue());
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

        $this->assertSame([3, 2, 1], $result->toArrayValues());
        $this->assertSame(3, $result->getLength());
    }

    public function testReverseThrowsWhenListEmpty(): void
    {
        $list = DoublyLinkedList::empty();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(ErrorMessages::LINKEDLIST_IS_EMPTY);

        $list->reverse();
    }

    public function testToArrayReturnsNodesInOrder(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $nodes = $list->toArray();

        $this->assertCount(3, $nodes);
        $this->assertContainsOnlyInstancesOf(DoublyLinkedListNode::class, $nodes);
        $this->assertSame([1, 2, 3], array_map(fn($node) => $node->getValue(), $nodes));
    }

    public function testToArrayOnEmptyListReturnsEmptyArray(): void
    {
        $list = DoublyLinkedList::empty();

        $this->assertSame([], $list->toArray());
    }

    public function testToArrayValuesOnEmptyListReturnsEmptyArray(): void
    {
        $list = DoublyLinkedList::empty();

        $this->assertSame([], $list->toArrayValues());
    }


    // --- Functional ---

    public function testMapTransformsEachValue(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->map(fn($value) => $value * 2);

        $this->assertSame([2, 4, 6], $result->toArrayValues());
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

        $this->assertSame([2, 4], $result->toArrayValues());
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
        $this->assertSame([2, 3], $list->toArrayValues());
        $this->assertSame(2, $list->getLength());
    }

    public function testClearChangesListInPlace(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->clear();

        $this->assertSame($list, $result);
        $this->assertSame([], $list->toArrayValues());
        $this->assertSame(0, $list->getLength());
        $this->assertSame([], $list->toArray());
    }

    public function testClearAndKeepHeadChangesListInPlace(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->clearAndKeepHead();

        $this->assertSame($list, $result);
        $this->assertSame([1], $list->toArrayValues());
        $this->assertSame(1, $list->getLength());
    }

    public function testReverseChangesListInPlace(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->reverse();

        $this->assertSame($list, $result);
        $this->assertSame([3, 2, 1], $list->toArrayValues());
        $this->assertSame(3, $list->getLength());
    }

    public function testReverseTwiceRestoresOrder(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3, 4]);

        $list->reverse()->reverse();

        $this->assertSame([1, 2, 3, 4], $list->toArrayValues());
    }

    public function testReverseSingleElementList(): void
    {
        $list = DoublyLinkedList::of([1]);

        $list->reverse();

        $this->assertSame([1], $list->toArrayValues());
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
        $list = DoublyLinkedList::of([1, 2, 3]);

        $result = $list->map(fn($value) => $value * 2);

        $this->assertNotSame($list, $result);
        $this->assertSame([1, 2, 3], $list->toArrayValues());
        $this->assertSame([2, 4, 6], $result->toArrayValues());
    }

    public function testFilterReturnsNewListAndKeepsOriginal(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3, 4]);

        $result = $list->filter(fn($value) => $value % 2 === 0);

        $this->assertNotSame($list, $result);
        $this->assertSame([1, 2, 3, 4], $list->toArrayValues());
        $this->assertSame([2, 4], $result->toArrayValues());
    }

    public function testMappedListIsIndependentOfOriginal(): void
    {
        $list = DoublyLinkedList::of([1, 2, 3]);
        $copy = $list->map(fn($value) => $value);

        $list->append(4)->removeHead();

        $this->assertSame([1, 2, 3], $copy->toArrayValues());
        $this->assertSame([2, 3, 4], $list->toArrayValues());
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
        $this->assertSame($last, $list->getTail(), "$message: getTail()");

        $backward = [];
        $node = $list->getTail();
        for ($steps = 0; $node !== null && $steps <= count($expected); $steps++) {
            $backward[] = $node->getValue();
            $node = $node->getPrevious();
        }
        $this->assertSame(array_reverse($expected), $backward, "$message: values reached backward from the tail");
    }

    /**
     * The head node, or null for an empty list. get() returns values, so the
     * node is taken from the first item foreach yields (stops after one item,
     * so it is safe even if the chain were broken).
     */
    private function headNode(DoublyLinkedList $list): ?DoublyLinkedListNode
    {
        foreach ($list as $node) {
            return $node;
        }

        return null;
    }
}
