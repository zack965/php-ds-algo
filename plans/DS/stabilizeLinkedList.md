# Linked lists — next steps

Scope: `SingleLinkedList`, `CircularLinkedList`, `DoublyLinkedList`, their nodes, `ILinkedList`,
`ConcurrentModificationException`. Ordered by what to do first. Items 1–2 are small, safe and
don't change behavior for callers; item 3 must be settled before item 4.

---

## 1. Small fixes (no behavior change)

- **No-op changes on a one-value list raise `modCount`:** `reverse()` and `clearAndKeepHead()`
  on a one-value list change nothing but still count as a change (and throw inside `foreach`).
  Return early when `getLength() <= 1`, like the empty-list case.
- **`cleanupNodes()`** is an instance method called as `self::cleanupNodes(...)` (3 calls per
  list) → `$this->cleanupNodes(...)`; loose `$nodeStart == null` → `=== null` (all three).
- **`CircularLinkedList::clear()`:** `$this->tail->setNext(null)` after `cleanupNodes()` is
  redundant.
- **`CircularLinkedListTest.php`:** drop the PHPStan workaround (`count($seen)` instead of
  `$value`, ~line 1399); the `@return` it worked around is fixed.
- **`phpunit.xml`:** add `<ini name="memory_limit" value="512M"/>`, so a `clone` regression that
  loops forever fails instead of using memory without limit.

---

## 2. Interface additions

- **`Countable`:** `interface ILinkedList extends \IteratorAggregate, \Countable`, `count()`
  returns `getLength()`. Today `count($list)` throws `TypeError`.
- **Backward iteration for `DoublyLinkedList`:** e.g. `reverseIterator(): \Generator`
  (fail-fast like `getIterator()`), maybe via `IBidirectionalList extends ILinkedList`. Without
  it, Doubly offers nothing over Single.
- Optional: `\Stringable` (`__toString()`, e.g. `[1, 2, 3]`) and `\JsonSerializable` (today
  `json_encode()` gives `{}`).

---

## 3. Decisions to make before adding new methods

- **`set()` counts as a change** for the iteration rule (proposed); Java doesn't count value
  replacement, so decide explicitly.
- **Callback arguments:** new callbacks get `($value, $index)`, the existing
  `map`/`filter`/`reduce` only the value; align one way.
- **`replaceAll()` returns `int`** (the count), not `$this`; switch to `self` if chaining
  matters more.
- **`DoublyLinkedListNode` has no `setValue()`:** needed by `set()`, `swap()`, `transform()`,
  `replaceAll()` (or replace nodes and fix both links).
- **Factories:** `ofObjects()` duplicates `fromNodes()`; keep both, or drop them for `of()` and
  the builder (§6).

---

## 4. New methods (add to `ILinkedList` and all three lists, in small groups)

**Conventions for every new method:**

- **Changes in place** → returns `$this`; **new list** → this list unchanged; **read** →
  nothing changes.
- A successful change raises `modCount` by exactly 1, also for bulk methods (link nodes
  directly, don't call `append()`/`removeByValue()` in a loop). A call that throws, or that
  changes nothing, doesn't raise it.
- Values are compared with `GeneralArrayAlgorithms::equals()` (`===`, `NAN` matches `NAN`);
  indexes are 0-based; "not found" returns `-1`. Errors are `InvalidArgumentException` with
  `LINKEDLIST_IS_EMPTY`, `INDEX_OUT_OF_BOUND` or `NO_NODE_WITH_THIS_VALUE`.
- Methods taking a callback follow the iteration rule: check `$expectedModCount` after each
  call and throw `ConcurrentModificationException(ErrorMessages::LINKEDLIST_CHANGED_DURING_ITERATION)`.
- Methods that move links keep Circular's `tail` and ring, and Doubly's `previous` links,
  correct (`assertListStructure()` after each in the tests).
- An iterable argument is read completely before the list is changed.

### 4.1 First batch

| Method | Kind | Description | Errors / edge cases |
|---|---|---|---|
| `shift(): mixed` | change | Removes the head and returns its value | empty → `LINKEDLIST_IS_EMPTY` |
| `pop(): mixed` | change | Removes the tail and returns its value | empty → `LINKEDLIST_IS_EMPTY` |
| `insertAll(int $index, iterable $values): self` | change | Inserts all values in order at `$index`; keys ignored; one change | `INDEX_OUT_OF_BOUND`; empty iterable → nothing |
| `removeAll(mixed $value): self` | change | Removes every occurrence | none → unchanged |
| `removeIf(callable $predicate): self` | change | Removes every accepted value; the supported way to remove while walking | none → unchanged |
| `unique(): self` | change | Keeps the first occurrence of each value | — |
| `set(int $index, mixed $value): self` | change | Replaces the value at `$index` | `LINKEDLIST_IS_EMPTY` / `INDEX_OUT_OF_BOUND` |
| `swap(int $i, int $j): self` | change | Exchanges two values; `$i === $j` → nothing | `LINKEDLIST_IS_EMPTY` / `INDEX_OUT_OF_BOUND` |
| `sort(?callable $comparator = null): self` | change | Stable merge sort, default `<=>` | — |
| `rotate(int $steps): self` | change | Toward the tail (`rotate(1)`: `[1,2,3]` → `[3,1,2]`); negative toward the head | empty → unchanged |
| `concat(ILinkedList $other): self` | change | Appends `$other`'s values; `$list->concat($list)` doubles it | — |
| `splitAt(int $index): self` | change | Moves values from `$index` on into a new list and returns it | `INDEX_OUT_OF_BOUND` |
| `middle(): mixed` | read | Value at `intdiv(getLength(), 2)` | `LINKEDLIST_IS_EMPTY` |
| `nthFromEnd(int $n): mixed` | read | `$n`-th value from the tail (1 = tail) | `INDEX_OUT_OF_BOUND` |
| `lastIndexOf(mixed $value): int` | read | Index of the last occurrence | absent → `-1` |
| `countOf(mixed $value): int` | read | Number of occurrences | absent / empty → 0 |
| `find(callable $predicate, mixed $default = null): mixed` | read | First accepted value, else `$default` | — |
| `findIndex(callable $predicate): int` | read | Index of the first accepted value | none → `-1` |
| `some(callable $predicate): bool` | read | Any value matches | empty → `false` |
| `every(callable $predicate): bool` | read | All values match | empty → `true` |
| `isSorted(?callable $comparator = null): bool` | read | No value greater than the next | empty / one value → `true` |
| `slice(int $offset, ?int $length = null): self` | new list | Like `array_slice()` (non-negative) | `INDEX_OUT_OF_BOUND` |
| `join(string $separator = ', '): string` | read | `implode($separator, toArray())` | non-stringable value → `TypeError` |

### 4.2 Second batch

| Method | Kind | Description | Errors / edge cases |
|---|---|---|---|
| `removeRange(int $from, int $to): self` | change | Removes `$from` up to, not including, `$to`; one change | `INDEX_OUT_OF_BOUND`; equal → nothing |
| `removeValues(iterable $values): self` | change | Removes every occurrence of each value | absent ignored |
| `retainValues(iterable $values): self` | change | Keeps only values in `$values` | — |
| `removeNthFromEnd(int $n): self` | change | Removes the `$n`-th value from the tail | `INDEX_OUT_OF_BOUND` |
| `removeAdjacentDuplicates(): self` | change | `[1, 1, 2, 2, 1]` → `[1, 2, 1]` | — |
| `replaceAll(mixed $search, mixed $replacement): int` | change | Replaces every occurrence; returns the count | 0 → unchanged |
| `transform(callable $fn): self` | change | Replaces each value with `$fn($value, $index)` in place | callback changes list → `ConcurrentModificationException` |
| `insertSorted(mixed $value, ?callable $comparator = null): self` | change | Inserts before the first greater value | — |
| `moveToHead(int $index): self` | change | Moves one value to the head (LRU use) | `LINKEDLIST_IS_EMPTY` / `INDEX_OUT_OF_BOUND` |
| `moveToTail(int $index): self` | change | Moves one value to the tail | same |
| `reverseRange(int $from, int $to): self` | change | `reverseRange(1, 4)` on `[1..5]` → `[1, 4, 3, 2, 5]` | like `removeRange()` |
| `reverseInGroups(int $size): self` | change | `reverseInGroups(2)` on `[1..5]` → `[2, 1, 4, 3, 5]` | `$size` < 1 → `InvalidArgumentException` |
| `isPalindrome(): bool` | read | Same values from both ends | empty / one value → `true` |
| `min(?callable $comparator = null): mixed` | read | Smallest value (first of equals) | `LINKEDLIST_IS_EMPTY` |
| `max(?callable $comparator = null): mixed` | read | Largest value (first of equals) | `LINKEDLIST_IS_EMPTY` |
| `startsWith(ILinkedList $prefix): bool` | read | Begins with `$prefix`'s values | empty prefix → `true` |
| `endsWith(ILinkedList $suffix): bool` | read | Ends with `$suffix`'s values | empty suffix → `true` |
| `indexOfSequence(ILinkedList $sequence): int` | read | Index where `$sequence` first appears consecutively | absent → `-1`; empty → 0 |
| `partition(callable $predicate): array` | new lists | `[accepted, rejected]` in original order | — |
| `chunk(int $size): array` | new lists | Lists of `$size` values; last may be shorter | `$size` < 1 → `InvalidArgumentException` |
| `groupBy(callable $keyFn): array` | new lists | Keyed by `$keyFn($value, $index)`, first-appearance order | — |
| `flatMap(callable $fn): self` | new list | `$fn` returns an iterable; results joined | — |
| `takeWhile(callable $predicate): self` | new list | Leading values while the predicate holds | — |
| `dropWhile(callable $predicate): self` | new list | The rest after that leading run | — |
| `zip(ILinkedList $other): self` | new list | Pairs `[$a, $b]`; length of the shorter list | — |
| `interleave(ILinkedList $other): self` | new list | Alternates values; the longer list's rest at the end | — |
| `mergeSorted(ILinkedList $other, ?callable $comparator = null): self` | new list | Merges two sorted lists; ties → this list's value first | — |

---

## 5. Tests to add

- `modCount` exactness: every changing method raises it by exactly 1, and a failed or no-op
  call doesn't (reflection).
- A shared trait `tests/Support/LinkedListInvariantAssertions.php` for
  `assertListStructure()`/`headNode()`/`nodeAt()`, and one data provider over all three lists.
- `fromNodes()` copy tests: pre-linked nodes, the same node twice, keys not from 0, the caller's
  nodes unchanged.

---

## 6. Refactoring and new structures

- **Duplication:** the read-only methods, `equals()`, `cleanupNodes()` and the fail-fast checks
  are repeated almost line for line in the three classes → an `AbstractLinkedList` or traits.
- **Nodes:** no shared node interface; lists have no `__toString()`.
- **`LinkedListBuilder`:** one way to build any of the three lists from values:

  ```php
  namespace Zack\PhpDsAlgo\DataStructure\LinkedList;

  final class LinkedListBuilder implements \Countable
  {
      public static function create(): self;
      public static function from(iterable $values): self;              // keys ignored
      public static function fromList(ILinkedList $list): self;

      public function add(mixed $value): self;
      public function addMany(iterable $values): self;
      public function prepend(mixed $value): self;
      public function repeat(mixed $value, int $times): self;            // throws if $times < 0
      public function range(int $start, int $end, int $step = 1): self;  // throws if $step === 0

      public function map(callable $fn): self;
      public function filter(callable $fn): self;
      public function sort(?callable $comparator = null): self;          // stable
      public function reverse(): self;
      public function unique(): self;                                    // GeneralArrayAlgorithms::equals()

      public function count(): int;
      public function isEmpty(): bool;
      public function toArray(): array;
      public function clear(): self;

      public function buildSingle(): SingleLinkedList;                   // each build is a new list
      public function buildDoubly(): DoublyLinkedList;
      public function buildCircular(): CircularLinkedList;
      public function build(LinkedListType $type = LinkedListType::Single): ILinkedList;
  }

  enum LinkedListType { case Single; case Doubly; case Circular; }
  ```

  Errors: `InvalidArgumentException` with new constants `LINKEDLIST_BUILDER_NEGATIVE_REPEAT`,
  `LINKEDLIST_BUILDER_ZERO_STEP`. Tests in
  `tests/Unit/DataStructure/LinkedList/LinkedListBuilderTest.php`.
- **New structures:** circular doubly linked list; linked-list-backed `Stack` / `Queue`
  (`TODO.md` backlog #1).

---

## 7. Minor

- `var_export(CircularLinkedList::of([1, 2]))` warns "does not handle circular references" and
  the output is not valid PHP.
- `fromNodes()`: Single and Doubly loop to `count($nodes)`, Circular to `count($clonedNodes)`
  (same value; align).
- Docs: decide whether to keep or drop the README "Long lists" section and the `CHANGELOG.md`
  "Known" entry about long-list limits (`unserialize()`/`serialize()` of thousands of values).
