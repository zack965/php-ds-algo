# SingleLinkedList & CircularLinkedList

**Namespace:** `Zack\PhpDsAlgo\DataStructure\LinkedList\Single`
**Classes:** `SingleLinkedList`, `CircularLinkedList`, `SingleLinkedListNode`
**Contract:** `Zack\PhpDsAlgo\Contracts\ILinkedList` (shared with `DoublyLinkedList`)

## What it is

A **singly linked list** is a chain of nodes. Each node holds a value and a
reference to the next node. The list keeps a reference to the first node, the
**head**, and reaches every other element by following `next` links.

In this library the linked lists are **mutable**. Each operation that
changes the list (`append`, `prepend`, `insert`, `removeAt`, `reverse`, …)
changes it in place and returns the same list (`$this`), so calls can be
chained. Only `map()` and `filter()` build a **new** list.

```php
use Zack\PhpDsAlgo\DataStructure\LinkedList\Single\SingleLinkedList;

$list = SingleLinkedList::of([1, 2, 3]);
$list->append(4)->removeHead();

$list->toArray(); // [2, 3, 4]

$doubled = $list->map(fn($v) => $v * 2);
$doubled->toArray(); // [4, 6, 8]
$list->toArray();    // [2, 3, 4] — map() left it unchanged
```

## How it works

- `SingleLinkedListNode` holds a `value` and a `next` pointer, and prints as
  `Node(value=1, next=2)` when you debug it.
- `SingleLinkedList` holds the `head` and the list's `length`.
- Changing methods re-link the existing nodes and update `length`. Removed
  nodes are detached (their `next` is set to `null`).
- `prepend()` and `removeHead()` only touch the head, so both run in
  constant time. There is no `tail` reference, so `append()`,
  `removeTail()` and `getTail()` walk the whole chain.
- `reverse()` re-links the nodes in a single pass. If you also need the
  original order, copy first: `SingleLinkedList::of($list->toArray())`.

## Creating a list

You create lists through static factories:

```php
SingleLinkedList::empty();                 // empty list
SingleLinkedList::of([1, 2, 3]);           // from a list (keys 0, 1, 2, …)
SingleLinkedList::fromIterable($generator); // any iterable, one pass (arrays must be lists)
SingleLinkedList::fromNodes([$n1, $n2]);   // copies the nodes' values into new nodes
SingleLinkedList::ofObjects([$n1, $n2]);   // alias of fromNodes()
```

`of()` only accepts a real list: an array like `[5 => 'a']`, `['x' => 1]` or
`[1 => 'b', 0 => 'a']` throws `InvalidArgumentException`
(`ErrorMessages::LINKEDLIST_VALUES_NOT_A_LIST`). `fromIterable()` applies the
same rule to arrays; generators and other iterators are read in order and
their keys ignored. Use `array_values()` when an array's keys don't matter.

`fromNodes()` reads only the values of the nodes you pass. The list builds its
own nodes, so links the given nodes already had are ignored and the list never
changes them later.

## API

Every method in the Insertion and Removal groups returns `$this`.

### Insertion
```php
$list->prepend($value);              // add at the front
$list->append($value);               // add at the end
$list->insert($value, $index);       // add at a position (0..length)
$list->insertBefore($target, $value); // add before the first value equal to $target
$list->insertAfter($target, $value);  // add after the first value equal to $target
```

`insertBefore()`/`insertAfter()` were called `insertBeforeNode()`/`insertAfterNode()`.

### Removal
```php
$list->removeHead();
$list->removeTail();
$list->removeAt($index);
$list->removeByValue($value);
$list->clear();             // empty the list (does nothing if already empty)
$list->clearAndKeepHead();  // keep only the first value
```

### Access & search
```php
$list->get($index);      // the value at an index (get(0) is the first value)
$list->getTail();        // the last value
$list->contains($value); // true or false
$list->indexOf($value);  // position of the first match, or -1 if not found
$list->getLength();
$list->isEmpty();        // true when the list has no values
```

`get()`, `getTail()` and `toArray()` return **values**. They used to return
nodes, and there is no `getHead()`. `contains()` returns `false` for a
missing value and on an empty list; `get()` on an empty list throws
`LINKEDLIST_IS_EMPTY`. Lookups compare with strict `===`, so `contains('1')`
does not find `1`, and an object is only found if it is the same instance. The
one exception is `NAN`: it matches `NAN` (via `GeneralArrayAlgorithms::equals()`,
like `Set`), so a stored `NAN` can be found and removed.

### Transformation & functional methods
```php
$list->reverse();                                // in place
$list->map(fn($v) => $v * 2);                    // new list
$list->filter(fn($v) => $v % 2 === 0);           // new list
$list->reduce(fn($carry, $v) => $carry + $v, 0);
$list->toArray();                                // values
```

`toArrayValues()` was removed; `toArray()` now returns the values.

### Iteration
`SingleLinkedList` implements `IteratorAggregate`. `foreach` yields the
**values**, keyed `0, 1, 2, …` like an array (it used to yield the nodes):

```php
foreach ($list as $index => $value) {
    echo "$index: $value\n";
}
```

The nodes stay inside the list: no public method returns one, so nothing
outside the list can re-link the chain behind its back.

Iteration is **fail-fast**. Each list keeps a private counter, `modCount`,
that every successful change (`append`, `insert`, `removeHead`, `reverse`, …)
raises by one. `foreach` remembers it when it starts and throws
`ConcurrentModificationException` at its next step if it has changed:

```php
foreach ($list as $value) {
    $list->removeHead();   // ConcurrentModificationException at the next step
}
```

This turns "the loop silently skipped or repeated values" into a clear error.
To remove values while walking, collect them first, or use `filter()` to build
a new list. The rule is the same for `map()`/`filter()`/`reduce()`: changing
the list from inside their callbacks throws `ConcurrentModificationException`
right after that callback. This holds at every step, including a change made
while the last value is visited.

### Copying
`clone $list` copies the chain into new nodes, so the copy and the original
are independent: changing one never changes the other. (Before, `clone`
shared the nodes and a change to the copy corrupted the original.)

### Comparing
`$a->equals($b)` is `true` when `$b` (any of the three list types) holds the
same values in the same order, compared with strict `===` (`NAN` matching `NAN`). That cross-type
equality is deliberate: the internal links differ between the three lists, but
nothing public shows them, so only the values count. Never use `==` on
two lists: PHP compares their private nodes recursively, which stops the
script with a fatal `Error` on long (or circular) lists.

### Long lists
Removing nodes (`clear()`, `clearAndKeepHead()`) and dropping a list unlink
the nodes one at a time, so a list of any size is freed safely. Still to fix:
`serialize()` fails from about 6,200 values (store `toArray()` instead), and
`fromIterable()` with a generator that throws after about 74,700 values
crashes the process.

### Errors
Invalid operations throw `InvalidArgumentException` with a message from
`ErrorMessages`: `LINKEDLIST_IS_EMPTY`, `INDEX_OUT_OF_BOUND`,
`NO_NODE_WITH_THIS_VALUE`, `LINKEDLIST_VALUES_NOT_A_LIST` or
`LINKEDLIST_INVALID_NODE`. Your code gets a clear error instead of a silent
`null`. Changing a list during its own `foreach`, or inside a `map()`/
`filter()`/`reduce()` callback, throws `ConcurrentModificationException`
(above).

## Complexity

| Operation | `SingleLinkedList` | `CircularLinkedList` |
|---|---|---|
| `prepend` / `removeHead` | O(1) | O(1) |
| `append` | O(n) | O(1) |
| `getTail` | O(n) | O(1) |
| `insert` / `insertBefore` / `insertAfter` | O(n) | O(n) |
| `removeAt` / `removeTail` / `removeByValue` | O(n) | O(n) |
| `get` / `indexOf` / `contains` | O(n) | O(n) |
| `reverse` | O(n) | O(n) |
| `map` / `filter` / `reduce` / `toArray` | O(n) | O(n) |

Space: O(n). Changes re-use the existing nodes, so they need no extra space;
`map()` and `filter()` build a new chain.

## CircularLinkedList

`CircularLinkedList` has the same API, factories and mutable behavior as
`SingleLinkedList`. The difference is that the **tail links back to the
head**, and the list keeps a `tail` reference, so `append()` and `getTail()`
are O(1).

```php
use Zack\PhpDsAlgo\DataStructure\LinkedList\Single\CircularLinkedList;

$list = CircularLinkedList::of([1, 2, 3]);
$list->append(4)->prepend(0); // [0, 1, 2, 3, 4], still circular
$list->getTail();             // 4
iterator_to_array($list);     // [0, 1, 2, 3, 4] — each value once, no endless loop
```

Iteration, `toArray()`, `map()`, `filter()` and the other traversals visit
each element exactly once (they count `length` steps instead of waiting for a
`null`), so you use them the same way as on a regular list.

It compares values with strict `===` (`NAN` matching `NAN`), and its `foreach` and its
`map()`/`filter()`/`reduce()` callbacks are fail-fast, like `SingleLinkedList`. `clone`
makes an independent copy in O(n). Every change during its `foreach` throws,
including removals near the end and `clear()`/`clearAndKeepHead()`.

Circular lists are a natural fit for **round-robin** and **cyclic** problems.
Examples include rotating turns between players, scheduling tasks in a
repeating cycle, and cycling through playlist items or carousel slides.

## When to use it

- You build lists by **prepending**, or consume them from the head. Both run
  in O(1).
- You insert and remove in the middle while walking the list, without
  shifting an array.
- You want chainable editing (`$list->append(1)->removeHead()`) plus
  functional `map`, `filter` and `reduce`.
- You need a **cyclic** traversal, or O(1) appends (`CircularLinkedList`).

## When to choose something else

- **Frequent random access by index:** a plain PHP array gives O(1) index
  access.
- **Heavy appending at the end of a `SingleLinkedList`:** use
  `CircularLinkedList`, `ArrayStack` or `Queue`, which append in O(1).
- **Walking backward from a node:** `DoublyLinkedList` keeps a `previous`
  link on every node.
- **Fast membership checks:** `HashTable` or `Set`.
- **You need old versions to stay unchanged:** copy first with
  `SingleLinkedList::of($list->toArray())`; the lists no longer keep
  snapshots for you.
