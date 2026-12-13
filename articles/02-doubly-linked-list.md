# DoublyLinkedList

**Namespace:** `Zack\PhpDsAlgo\DataStructure\LinkedList\Doubly`
**Classes:** `DoublyLinkedList`, `DoublyLinkedListNode`
**Contract:** `Zack\PhpDsAlgo\Contracts\ILinkedList` (the separate
`IDoublyLinkedList` was removed; all three lists share `ILinkedList`)

## What it is

A **doubly linked list** is a chain of nodes where each node points to both
its **next** and its **previous** neighbor, so the chain can be walked in
either direction. In this library the nodes are internal: the list uses the
`previous` links itself, but there is no public backward iteration yet (see
"Iteration" below).

`DoublyLinkedList` implements the same `ILinkedList` contract as
`SingleLinkedList`. Like its singly linked counterpart, it is **mutable**:
every operation that changes the list does it in place and returns the same
list, so calls can be chained. `map()` and `filter()` return a new list.

```php
use Zack\PhpDsAlgo\DataStructure\LinkedList\Doubly\DoublyLinkedList;

$list = DoublyLinkedList::of(['a', 'b', 'c']);
$list->insert('x', 1);

$list->toArray(); // ['a', 'x', 'b', 'c']
$list->get(2);    // 'b'

foreach ($list as $i => $value) {
    echo "$i: $value\n"; // 0: a, 1: x, 2: b, 3: c
}
```

## How it works

- `DoublyLinkedListNode` holds a `value`, a `next` pointer and a `previous`
  pointer. It prints as `Node(value=..., previous=..., next=...)`, so you can
  see both neighbors at once while debugging.
- Every insertion and removal updates the links on **both sides** of the
  change, so `next` and `previous` always agree. Removed nodes are detached
  (`next` and `previous` set to `null`).
- `reverse()` swaps `next` and `previous` on every node in one pass.
- The list keeps only a `head`, so reaching the end walks the chain.

## Creating a list

```php
DoublyLinkedList::empty();
DoublyLinkedList::of([1, 2, 3]);           // a list only: [5 => 'a'] throws
DoublyLinkedList::fromIterable($generator); // any iterable (arrays must be lists)
DoublyLinkedList::fromNodes([$n1, $n2]);   // copies the values; your nodes stay untouched
DoublyLinkedList::ofObjects([$n1, $n2]);
```

`of()` throws `InvalidArgumentException`
(`ErrorMessages::LINKEDLIST_VALUES_NOT_A_LIST`) unless its keys are exactly
`0, 1, 2, …`; `fromIterable()` does the same for arrays. Generators and
other iterators are read in order with their keys ignored, and the
`previous` links are set as each value is added.

## API

The API matches [`SingleLinkedList`](01-single-linked-list.md):

- **Insertion:** `prepend`, `append`, `insert`, `insertBefore`,
  `insertAfter` (formerly `insertBeforeNode` / `insertAfterNode`)
- **Removal:** `removeHead`, `removeTail`, `removeAt`, `removeByValue`,
  `clear`, `clearAndKeepHead`
- **Access:** `get` and `getTail` (values, not nodes), `contains`
  (`true`/`false`, strict `===`, `NAN` matching `NAN`), `indexOf`, `getLength`, `isEmpty`
- **Comparing:** `equals($other)` — same values in the same order, strict
  `===`, any list type (deliberate: a doubly and a singly list with the same
  values are equal, since the `previous` links are never visible). Never use `==` on two lists: it ends in a fatal
  `Error` ("Nesting level too deep") because of the `previous` links.
- **Transformation:** `reverse`, `map`, `filter`, `reduce`, `toArray`
  (values; `toArrayValues` was removed)
- **Iteration:** `foreach` over values, head to tail, keyed `0, 1, 2, …`
  (`IteratorAggregate`; it used to yield nodes). Fail-fast: changing the list
  inside the loop throws `ConcurrentModificationException`, at every step
  (including while the last value is visited).
- **Copying:** `clone $list` makes an independent copy (new nodes).
- **Freeing:** `clear()`, `clearAndKeepHead()` and the destructor unlink the
  nodes (both `next` and `previous`) one at a time.
- **Callbacks:** the list must not be changed inside a `map()`/`filter()`/
  `reduce()` callback (same rule as `foreach`): a change throws
  `ConcurrentModificationException` right after that callback.

No public method returns a node, so the `previous` links can't be reached
from outside, and there is **no backward iteration yet**. Until one is
added, reverse the values yourself:

```php
foreach (array_reverse($list->toArray()) as $value) {
    echo $value;
}
```

Errors use the same `ErrorMessages` constants and `InvalidArgumentException`
as the singly linked list.

## Complexity

| Operation | Time |
|---|---|
| `prepend` / `removeHead` | O(1) |
| `append` / `insert` / `insertBefore` / `insertAfter` | O(n) |
| `removeTail` / `removeAt` / `removeByValue` | O(n) |
| `get` / `indexOf` / `contains` / `getTail` | O(n) |
| `reverse` | O(n) |
| `map` / `filter` / `reduce` / `toArray` | O(n) |

Space: O(n). Each node stores one more pointer than a singly linked node.
Today that extra pointer buys little from the outside: `removeTail()` and
`getTail()` still walk from the head because the list keeps no `tail`.

## When to use it

- You need a sequence that will **move in both directions** (browser-style
  back/forward history, text-editor cursors, playlists with "previous" and
  "next") — once backward iteration and a `tail` are added. Today the public
  API is the same as `SingleLinkedList`'s.
- You want the same chainable editing and functional methods as the singly
  linked list.

## When to choose something else

- **Forward-only traversal with frequent prepends:** `SingleLinkedList`
  prepends in O(1) and uses less memory per node.
- **Index-based access:** a plain PHP array.
- **Push/pop at both ends as a work queue:** `Deque` is designed for that
  access pattern.
