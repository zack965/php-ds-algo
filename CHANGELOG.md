# Changelog

All notable changes to `zack965/php-ds-algo` are documented in this file,
release by release, newest first. Format loosely follows
[Keep a Changelog](https://keepachangelog.com/); versions follow
[Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added

- `HashTableNode` (`src/DataStructure/HashTabe/`) — holds a stored value and an optional
  original index.
- `HashTable::insert()` and `IHashTable::insert()` take an optional `?int $originalIndex`
  (other implementations of `IHashTable` must add the parameter).
- Static `ArraySearchAlogorthme::hashingSearch(array $data, mixed $target): int|false` — builds a
  `HashTable` from a list and returns the index of the first occurrence of the target. Throws
  `InvalidArgumentException` (`ErrorMessages::HASHING_SEARCH_NOT_A_LIST`) if the input is not
  a list.
- `SundayAlgorithm::run(string $string, string $pattern): int`
  (`src/Algorithmes/Strings/SundayAlgorithm.php`) — Sunday (Quick Search) substring search.
  Returns the byte offset of the **first** match, `-1` if there is none, `0` for an empty
  pattern; never throws. O(n · m) worst case. 35 tests in
  `tests/Unit/Algorithmes/Strings/SundayAlgorithmTest.php`. Documented in the README under
  [String Matching — SundayAlgorithm](README.md#string-matching--sundayalgorithm) and in
  `documentation/StringAlgorythmes/SundayAlgorithm.md`.

### Changed

- `HashTable` stores `HashTableNode` entries instead of raw values.
- `HashTable::getValuePosition()` also returns `originalIndex` (`null` if none was given).

## [v0.6.0] — 2026-12-13

### Added

**Algorithms — graphs**
- `Zack\PhpDsAlgo\Algorithmes\Graph\TopologicalSort` (`src/Algorithmes/Graph/TopologicalSort.php`) —
  `run(IGraph $graph): array` returns every node in an order where each edge `A → B` places `A`
  before `B`. DFS finish-order method, implemented iteratively with an explicit stack of
  `Enter`/`Finish` tasks and a three-state `NodeState` (`Unvisited`/`InProgress`/`Done`), so deep
  dependency chains can't overflow the call stack and cycles are detected for free (an edge into
  an `InProgress` node is a back edge). O(V + E) time, O(V) space. Throws `RuntimeException` for
  an undirected graph (`The graph must be directed`) or a cyclic one, self-loops included
  (`The graph must be acyclic - (non cyclic): back edge X -> Y`). Closes the "topological sort"
  1.0 blocker in `missing.md`. 17 tests in `tests/Unit/Algorithmes/TopologicalSortTest.php`,
  100% method/line coverage. Documented in the README under
  [Topological Sort — TopologicalSort](README.md#topological-sort--topologicalsort) and in the
  new `articles/18-topological-sort.md`.

**Algorithms — strings** (`src/Algorithmes/Strings/`, namespace `Zack\PhpDsAlgo\Algorithmes\Strings`)
- `NaiveAlgorithmPatternSearch::run(string $text, string $pattern): array` — brute-force
  substring search. Returns every match, overlapping ones included, as
  `['start_index' => int, 'end_index' => int]` (start inclusive, end exclusive); `[]` when there
  is no match. Throws `RuntimeException` if the text or the pattern is empty, or if the pattern
  is longer than the text. O(n · m) time. 21 tests.
- `RabinKarpAlgorithm::run(string $text, string $pattern): int` — hash-based substring search
  (base 256, modulus 101). Returns the byte index of the **first** match, `-1` if there is none,
  `0` for an empty pattern. A hash match is always confirmed by comparing the strings, so a
  collision is never reported as a match. Throws `RuntimeException` if the pattern is longer
  than the text. Each window is hashed from scratch (no rolling hash yet), so it is O(n · m).
  29 tests.
- `HammingDistance` — `run(string $a, string $b): int` counts the byte positions where two
  equal-length strings differ (case sensitive; `InvalidArgumentException` if the byte lengths
  differ). `bitDistance(int $a, int $b): int` counts the differing bits of two integers
  (zero-padded binary; negative integers compared in 64-bit two's complement, so
  `bitDistance(-1, 0) === 64`). O(n) time, O(1) space. 40 tests.
- `RunLengthEncoding` — `encode(string $text, bool $escapeSpecialCharacters = false): string`
  writes each run of identical bytes as `<byte><count>`, joined by `|`
  (`'aaabbc'` → `'a3|b2|c1'`). Works on bytes, so any byte (digits, `|`, whitespace, multibyte
  UTF-8) round-trips. With `$escapeSpecialCharacters`, `\`, `\n`, `\r`, `\t`, `\0`, `\v`, `\f`
  are escaped first (`decode()` does not undo this). `decode(string $text): string` reverses
  `encode()`; input that `encode()` couldn't have produced is not validated. 1,927 tests (encode
  + decode, including round-trips).
- New `ErrorMessages` constants `RLE_ODD_LENGTH`, `RLE_NON_NUMERIC_COUNT`,
  `RLE_INVALID_CHARACTERS`.

**Helpers**
- `Zack\PhpDsAlgo\Helpers\Algorythmes\AsciString` — a small helper (not an algorithm) that
  gives the ASCII code of a character: `getAsciiCodes()` (map of `'a'`–`'z'` to
  97–122) and `getAsciiCode(string $character): ?int` (`null` for anything else). 18 tests.

**Data structures — linked lists**
- `clone` on all three linked lists makes an independent copy (it used to share the nodes, so
  changing the copy corrupted the original).
- `equals(ILinkedList $other): bool` on the three linked lists — same values in the same order
  (strict `===`), across list types by design: the list type is not compared, since the
  internal links are never visible (to also require the same type, compare `::class`). Use it
  instead of `==`, which ends in a fatal `Error` on
  equal circular/doubly lists and on long singly lists.
- `isEmpty(): bool` on the three linked lists and in `ILinkedList`.
- New `Zack\PhpDsAlgo\Exception\ConcurrentModificationException` (extends `RuntimeException`),
  thrown when a list is changed during an iteration (see Changed).
- New `ErrorMessages` constants `LINKEDLIST_VALUES_NOT_A_LIST`, `LINKEDLIST_INVALID_NODE` and
  `LINKEDLIST_CHANGED_DURING_ITERATION` (the `ConcurrentModificationException` message, used by
  `getIterator()`/`map()`/`filter()`/`reduce()` in all three lists instead of an inline string).

**Tooling**
- PHPStan (`phpstan/phpstan` ^2.2, dev): `phpstan.neon.dist` at level 5 over `src/` and
  `tests/`, with `phpstan-baseline.neon`; run with `composer stan`.

### Changed

- **Breaking — graph algorithm namespaces.** The graph algorithms moved into
  `src/Algorithmes/Graph/`:
  - `Zack\PhpDsAlgo\Algorithmes\GraphBreadthFirstTraversal` →
    `Zack\PhpDsAlgo\Algorithmes\Graph\GraphBreadthFirstTraversal`
  - `Zack\PhpDsAlgo\Algorithmes\GraphDepthFirstTraversal` →
    `Zack\PhpDsAlgo\Algorithmes\Graph\GraphDepthFirstTraversal`
  - `Zack\PhpDsAlgo\Algorithmes\DijkstraAlgorithm\{DijkstraAlgorithm, DijkstraAlgorithmDistance}`
    → `Zack\PhpDsAlgo\Algorithmes\Graph\DijkstraAlgorithm\{…}`

  Update your `use` statements. The README, `articles/06`, `articles/12`, `TODO.md`,
  `PathToOnePointO.md` and `missing.md` use the new namespaces.
- **Breaking — linked lists** (`SingleLinkedList`, `CircularLinkedList`, `DoublyLinkedList`):
  - Mutable instead of persistent: insert/remove/clear/`reverse` methods change the list in
    place and return `$this` (chainable); `map()`/`filter()` still return a new list.
  - `getHead()` removed; `get(int $index)`, `getTail()` and `toArray()` return **values**
    instead of nodes (`get($i)->getValue()` → `get($i)`); `toArrayValues()` removed (use
    `toArray()`).
  - `foreach` yields the **values** (keyed `0, 1, 2, …`) instead of the nodes, so no public
    method exposes a node any more. `DoublyLinkedList` has no public backward traversal
    until a reverse iterator is added.
  - `contains()` returns `bool`: `false` for a missing value and on an empty list (it used to
    throw `NO_NODE_WITH_THIS_VALUE` / `LINKEDLIST_IS_EMPTY`).
  - `clear()`, `clearAndKeepHead()` and `reverse()` on an empty list do nothing and return
    `$this` (they used to throw `LINKEDLIST_IS_EMPTY`); the no-op is not counted as a change, so
    it never breaks an iteration.
  - `indexOf()` returns `-1` for a missing value (it used to throw `NO_NODE_WITH_THIS_VALUE`).
    An empty list still throws `LINKEDLIST_IS_EMPTY`. `insertBefore()`/`insertAfter()` still
    throw `NO_NODE_WITH_THIS_VALUE` for a missing target.
  - `get()` on an empty list throws `LINKEDLIST_IS_EMPTY` (was `INDEX_OUT_OF_BOUND`); out of
    range on a non-empty list is still `INDEX_OUT_OF_BOUND`.
  - `contains()`/`indexOf()`/`insertBefore()`/`insertAfter()`/`removeByValue()` compare with
    strict `===` in all three lists (`SingleLinkedList`/`DoublyLinkedList` used loose `==`),
    through `GeneralArrayAlgorithms::equals()` like `Set`/`HashSet`: `NAN` matches `NAN`, so a
    stored `NAN` can be found, removed and compared (`equals()` included).
  - Iteration is fail-fast. Rule: a list must not be changed during any iteration (`foreach`
    or a `map()`/`filter()`/`reduce()` callback). A change makes that iteration throw
    `ConcurrentModificationException` at its next step (the change is kept), at every step,
    including while the last value is visited.
  - `ILinkedList` gains `equals()` and `isEmpty()` (classes implementing it must add them).
  - `insertBeforeNode()`/`insertAfterNode()` renamed to `insertBefore()`/`insertAfter()`.
  - `IDoublyLinkedList` removed; `DoublyLinkedList` implements `ILinkedList`.
  - `of()` and `fromIterable()` (for arrays) throw `InvalidArgumentException`
    (`LINKEDLIST_VALUES_NOT_A_LIST`) when the array isn't a list (`array_is_list()` false),
    instead of reading `$values[0]`, `$values[1]`, … and silently storing `null` with a warning.
  - `fromNodes()`/`ofObjects()` error message comes from `LINKEDLIST_INVALID_NODE` and names
    the full node class (`DoublyLinkedList` used to name `SingleLinkedListNode`).
  - `DoublyLinkedList::fromIterable()` reads with `foreach` (like the other two lists) instead
    of `count()` + `$values[$i]`: generators work (they threw `TypeError`) and iterators with
    keys other than `0, 1, 2, …` give their values (they gave `null` plus a warning).
  - `DoublyLinkedList::__clone()` resets the copy's change counter, like the other two lists
    (no visible effect).
  - Every public method and `ILinkedList` has PHPDoc matching the code (exact error constants,
    cost, `@throws`). Linked-list tests: 798 tests across the three lists and their nodes.
  - Documented in the README and in the rewritten `articles/01-single-linked-list.md` /
    `articles/02-doubly-linked-list.md`.
- Docs: all articles in `articles/` revised.

### Fixed

- Linked lists: freeing a `SingleLinkedList` (or `clear()`/`clearAndKeepHead()` on a
  `CircularLinkedList`) of about 74,700+ values crashed PHP with a segmentation fault (the chain
  was freed recursively). The lists now unlink their nodes one by one in `clear()`,
  `clearAndKeepHead()` and a new `__destruct()`.
- Linked lists: `clone` on a non-empty `CircularLinkedList` never finished (it ran out of memory).
- Linked lists: changing a list inside a `map()`/`filter()`/`reduce()` callback now throws
  `ConcurrentModificationException`, in all three lists. Before, `CircularLinkedList` crashed
  with `Error: Call to a member function getValue() on null`, and in all three a callback that
  appended made the call never return (`SingleLinkedList`/`DoublyLinkedList` also silently
  stopped early when the visited value was removed).
- Linked lists: `foreach` let some changes through without an exception (the loop just ended,
  so the caller could believe every value was visited): in `SingleLinkedList`/
  `DoublyLinkedList` any change made at the last value; in `CircularLinkedList` removals and
  `reverse()` at the last value, removals at the second-to-last value, and
  `clear()`/`clearAndKeepHead()` anywhere. `getIterator()` now checks again right after each
  `yield`. Tested with every changing method at every position of each list.
- Linked lists: `SingleLinkedList::fromNodes()` / `DoublyLinkedList::fromNodes()` (and
  `ofObjects()`) linked the caller's nodes in place, keeping their old links (wrong
  `getLength()` for pre-linked nodes, a cycle for the same node twice, a doubly head with a
  `previous`) and changing them on later `append()`s. They now copy the values into new nodes,
  like `CircularLinkedList::fromNodes()`.
- `ArraySearchAlogorthme` interpolation search: the estimated position is cast to `int` before
  it is used as an array index (a fractional estimate gave a float key).

### Removed

- `SingleLinkedList`/`CircularLinkedList`/`DoublyLinkedList::getHead()` and `toArrayValues()`.
- `IDoublyLinkedList`.

### Known

- `unserialize()` of a linked list with 4,096+ values throws an uncaught `Error` from the new
  destructor (it returned `false` before); `serialize()` fails from about 6,200 values; see
  `stablize/DS/stabilizeLinkedList.md` §7.
- The new string algorithms (`NaiveAlgorithmPatternSearch`, `RabinKarpAlgorithm`,
  `HammingDistance`, `RunLengthEncoding`) don't have README sections yet, and neither does the
  `AsciString` helper.

## [v0.5.0] — 2026-09-12

### Added

**Data structures**
- `CircularLinkedList` (`src/DataStructure/LinkedList/Single/`) — a circular singly-linked
  list: same persistent, clone-then-splice pattern as `SingleLinkedList` (reuses
  `SingleLinkedListNode`, private constructor, static factories `empty()`/`of()`/
  `fromNodes()`/`fromIterable()`/`ofObjects()`), but the tail's `next` wraps back to the head
  instead of pointing to `null`. Because there's no `null` terminator, every traversal
  (`getIterator()`, `toArray()`, `toArrayValues()`, `map()`, `filter()`, `reduce()`,
  `contains()`, `indexOf()`) is bounded by the tracked node count instead of a
  `while ($current !== null)` loop. Full insertion/removal/access/transformation/functional
  method parity with `SingleLinkedList`. 90.62% method / 99.07% line test coverage.
  Documented in the README under [CircularLinkedList](README.md#circularlinkedlist) and in
  `articles/01-single-linked-list.md`.
- `Deque` (`src/DataStructure/Queue/Deque.php`, new `IDeque` contract extending `IQueue`) —
  extends `Queue`, adding `enqueueFront()` and `dequeueTail()` to push/pop at the front too.
  100% method/line test coverage. Documented in the README under [Deque](README.md#deque) and
  in `articles/04-queue.md`.
- `BinaryTree` / `BinarySearchTree` (`src/DataStructure/Tree/`, over a shared `AbstractTree`
  base and `BinaryTreeNode`; new `ITree`/`IBinaryTree`/`IBinarySearchTree` contracts) — the
  first non-linear structures besides `Graph`. **Mutable**, like `ArrayStack`/`Queue`/the
  heaps — not the clone-then-splice persistent pattern the linked lists use.
  `AbstractTree` provides `getRoot()`, `isEmpty()`, `clear()`, `getHeight()`, `contains()`,
  `levelOrder()`/`toArray()`, `count()`, and an in-order `getIterator()` (distinct from the
  breadth-first `levelOrder()`). `BinaryTree` fills breadth-first on `insert()` (allows
  duplicate values), plus `preOrder()`/`inOrder()`/`postOrder()`, `search()`/`remove()`,
  `isFull()`/`isComplete()`/`isPerfect()`/`isBalanced()`, and `getDiameter()`.
  `BinarySearchTree` maintains BST order on `insert()`/`remove()`/`search()` (duplicates
  ignored), plus `min()`/`max()`, `predecessor()`/`successor()`, `floor()`/`ceiling()`/
  `findClosest()`, `rangeSearch()`/`countInRange()`, `kthSmallest()`/`kthLargest()`,
  `lowestCommonAncestor()`, `isValid()`, and a genuine Day-Stout-Warren `balance()` (not AVL
  rotation) that flattens an `n`-node chain down to the height of a complete binary tree with
  the same node count. 72.22%/95.91% method/line coverage on `BinaryTree`, 82.76%/95.45% on
  `BinarySearchTree`, 100%/100% on `BinaryTreeNode`. Documented in the README under
  [BinaryTree & BinarySearchTree](README.md#binarytree--binarysearchtree) and in the new
  `articles/16-binary-search-tree.md`.

**Algorithms**
- `ArraySortAlgorythmes::heapSort()` — backed by `MinHeap`: builds a heap from the input and
  extracts the minimum `size()` times. O(n log n) in every case; O(n) auxiliary space for the
  heap, `$data` itself untouched.
- `ArraySortAlgorythmes::bucketSort()` — partitions into `max(1, floor(sqrt(n)))` equal-width
  buckets by value range, sorts each bucket independently with `insertionSort()`, then
  concatenates in order. Every element is validated up front: anything that isn't an `int` or
  `float` throws `InvalidArgumentException` before any bucketing work runs. `ArraySortAlgorythmes`
  is now 100% method/line covered end to end (bubble/selection/insertion/merge/quick/heap/bucket).
- `AlgorythmesGlobalHelpers::getMinAndMax()` — single-pass min/max helper backing `bucketSort()`,
  now with its own direct test coverage (previously only exercised indirectly).
- `Zack\PhpDsAlgo\Algorithmes\Strings\KMP` — Knuth-Morris-Pratt substring search
  (`calculateLspTable()` + `run()`), closing the string-matching category gap. 100%
  method/line coverage. Documented in the README under
  [String Matching — KMP](README.md#string-matching--kmp) and in the new `articles/17-kmp.md`.
- `DijkstraAlgorithmDistance` gained its own dedicated test file (previously only exercised
  indirectly through `DijkstraAlgorithmTest`), now 100% method/line covered.

**Docs**
- New articles: `articles/16-binary-search-tree.md` (the whole tree hierarchy, including full
  root-cause writeups for all three logic bugs below) and `articles/17-kmp.md`.
- `articles/01-single-linked-list.md` gained a `CircularLinkedList` section;
  `articles/04-queue.md` gained a `Deque` section; `articles/08-sorting-algorithms.md` gained
  heap sort and bucket sort sections; `articles/00-overview.md`'s index and "two halves" prose
  updated for all of the above.
- New README sections for [CircularLinkedList](README.md#circularlinkedlist),
  [Deque](README.md#deque), [BinaryTree & BinarySearchTree](README.md#binarytree--binarysearchtree),
  and [String Matching — KMP](README.md#string-matching--kmp), plus updated Table of Contents,
  Exceptions & Error Handling, Known Quirks & Gotchas, Project Structure, and Roadmap sections.
- `missing.md`, `PathToOnePointO.md`, `features.md`, and `TODO.md` all reconciled against this
  release — `Deque`/`BinarySearchTree`/`BinaryTree`/`CircularLinkedList` moved from
  "0%/missing coverage" to done with real coverage figures, heap/bucket sort and KMP moved out
  of their backlogs, and `features.md` §1's "every new structure should be persistent"
  convention corrected to note that in practice only the linked lists ever followed it.

### Changed

- `Queue`'s constructor now accepts `$maxCapacity` as a second argument, defaulting to
  `PHP_INT_MAX` (effectively unbounded) instead of leaving the property uninitialized.
  `enqueue()` now checks `isFull()` (`count() >= maxCapacity`) instead of a separate
  `count() > maxCapacity` check, removing a previous one-item capacity overshoot. Both the
  constructor and `setMaxCapacity()` throw `InvalidArgumentException` if the capacity would be
  smaller than the queue's current/initial size, rather than allowing an inconsistent state.
- `BinarySearchTree::min()`/`max()`'s docblocks corrected from "O(log n) average, O(n) worst
  case" to reflect what they actually do: an unconditional O(n) breadth-first scan over every
  node, not a BST-order descent.
- PHPDoc completed across every method touched by this release that lacked one:
  `CircularLinkedList`, `AbstractTree`, `BinaryTree`, `BinarySearchTree` (including the DSW
  rebalancing internals), `Queue`, `Deque`, `IDeque`, `AlgorythmesGlobalHelpers`. Also fixed a
  pre-existing broken Markdown code fence in the README that silently swallowed the entire
  "Exceptions & Error Handling" heading and table into a literal code block.

### Fixed

- **`src/DataStructure/Tree/BinarryTree.php` / `IBinarryTree.php` were misspelled filenames**
  declaring correctly-spelled `BinaryTree`/`IBinaryTree` classes inside — a PSR-4 mismatch
  that made both completely unreachable via normal autoloading (`use
  Zack\PhpDsAlgo\DataStructure\Tree\BinaryTree;` failed with "class does not exist"). Renamed
  both files to match; no code inside either changed.
- **Every BFS-based method across `AbstractTree`/`BinaryTree`/`BinarySearchTree` crashed** —
  `contains()`, `levelOrder()`, `BinarySearchTree::min()`/`max()`, and
  `BinaryTree::isComplete()`/`insert()`/`remove()`/`search()` all built a bare `new Queue()`
  and called `enqueue()` on it without ever setting a capacity, hitting `Queue`'s previous
  uninitialized-by-default `$maxCapacity`. Resolved by the `Queue` capacity default change
  above rather than patching each of the 8 call sites individually.
- **`BinarySearchTree::isValid()` crashed with a `TypeError`** on any non-empty tree. Its
  private `inOrderCheck()` helper was declared `inOrderCheck(BinaryTreeNode $node, ...)` —
  missing the `?` every sibling recursive helper in the class has — yet was always first
  called with a leaf's `null` child.
- **`BinaryTree::isBalanced()` always returned `false`**, for every tree including an empty
  one. `checkBalance()` used the same value, `-1`, to mean both "this child is empty" (the
  recursion's base case) and "an imbalance was found downstream," so a leaf's two empty
  children looked identical to a detected imbalance and that false signal propagated to the
  root. Fixed by making an empty subtree's height `0` instead of `-1`, freeing `-1` to mean
  only "imbalance found."
- **`BinaryTree::getDiameter()` was off by one edge.** `calculateHeight()` combined child
  heights as `leftHeight + rightHeight + 1`; reconciled against the shared height convention
  (empty `-1`, leaf `0`, else `1 + max(...)`), reaching a leaf on each side costs one more
  edge than that, so the correct combination is `leftHeight + rightHeight + 2`.
- **`CircularLinkedList::insert()` computed the wrong tail for a genuine middle insert**
  (`0 < $index < length`) — it walked forward using the *old* length instead of the new
  (one-longer) one, landing one node short. The chain itself, walked by hand from the head,
  was still correct and wrapped around properly; only the list's own tracked `$tail`
  reference (and therefore `getTail()`) was wrong, no longer satisfying "tail's `next` is the
  head." `insertBeforeNode()`/`insertAfterNode()` (which delegate to `insert()`) inherited the
  same bug for any target that wasn't the head or the tail.
- **`ArraySortAlgorythmes::bucketSort()` threw `DivisionByZeroError` on all-identical *float*
  input** (e.g. `[2.5, 2.5, 2.5]`). The zero-range guard compared `$range === 0`, but
  subtracting two floats produces a `float` `0.0`, and `0.0 === 0` is `false` in PHP — so the
  guard never caught a float zero-range, falling through to divide by a zero-width bucket.
  Fixed by comparing loosely (`$range == 0`) at the point that actually assigns each value to
  a bucket. All-identical *int* input (e.g. `[5, 5, 5]`) was never affected, since subtracting
  two ints stays an `int`. (The other, earlier `$range === 0` check — computing
  `$bucketWidth` — was left as strict comparison; it's now purely a harmless dead value in the
  float-zero-range case, since every element takes the fixed branch before `$bucketWidth`
  would ever be used.)

### Removed

- `tests/Unit/SortingAlgorithmsTest.php` — orphaned after the top-level
  `Zack\PhpDsAlgo\SortingAlgorithms` legacy duplicate it was written for had already been
  deleted; it had drifted into re-testing `ArraySortAlgorythmes::selectionSort()` and
  `AlgorythmesGlobalHelpers::swapValuesOfArray()`, both already fully covered by their own
  dedicated test files.

## [v0.4.0] — 2026-08-22

### Added

**Data structures**
- `HashTable` (`src/DataStructure/HashTabe/`, new `IHashTable` contract) — a separate-chaining
  hash table (really a hash *set*: values act as their own keys, and duplicates are allowed
  as separate entries rather than deduplicated). Generic over any hashable value
  (`@template T`) — strings hash directly, other scalars/`null`/arrays/objects via
  `serialize()`, `-0.0` canonicalized to `0.0` so it matches PHP's `-0.0 === 0.0`,
  closures/resources rejected with `InvalidArgumentException`. Auto-resizes (doubles
  capacity) once the load factor exceeds `0.7`. Implements `IteratorAggregate`/`Countable`.
  100% method/line test coverage.
- `HashMap` / `HashMapNode` (`src/DataStructure/HashTabe/`, new `IHashMap` contract) — a
  proper key-value map living alongside `HashTable`, sharing its hashing approach but keyed
  independently of the stored value. `put()` upserts (insert-or-replace); `update()` is the
  must-already-exist counterpart; `get()` returns `null` for a missing key rather than
  throwing. Same generic-key hashability rules as `HashTable`'s values — values themselves
  have no such restriction. Implements `IteratorAggregate`/`Countable`. 100% method/line
  test coverage.
- `Set` (`src/DataStructure/Set/`, new `ISet` contract) — a plain, array-backed collection
  of unique values, de-duplicated via strict `===` comparison (with two `NAN` floats treated
  as equal to each other — see `GeneralArrayAlgorithms::equals()` below). Set-algebra
  operations (`union`, `intersection`, `difference`, `isSubsetOf`, `isSupersetOf`, `equals`)
  and indexed access (`get(int $index)`, `indexOf(mixed $value)`, `update(mixed $oldValue,
  mixed $newValue)`). `union()`/`intersection()`/`difference()` are pure and always return a
  new `Set`; every other mutating method (`add`/`remove`/`clear`/`update`) changes the
  receiver in place. No hashing — membership is a linear `O(n)` scan, trading `HashTable`'s
  lookup speed for simplicity. Implements `IteratorAggregate`/`Countable`. 100% method/line
  test coverage; full internals walkthrough in `articles/15-set.md`.
- `HashSet` (`src/DataStructure/HashTabe/`, new `IHashSet` contract) — `Set`'s hashed
  sibling: each bucket is a real `Set` instance rather than a raw array, so `HashSet` is a
  genuine set (inserting an equal value twice is a no-op), unlike the bag-like `HashTable`.
  Narrower generic bound than `HashTable`/`HashMap` — `@template T of scalar|object`, so
  `null` and arrays are rejected in addition to closures/resources. Objects are hashed by
  identity (`spl_object_id()`) rather than by value (`serialize()`); membership is always
  `===`, so this only changes which bucket a lookup starts scanning, never correctness.
  `update()` never throws — an unhashable value or a no-op rename just returns `false`/`true`.
  Implements `IteratorAggregate`/`Countable`.

**Algorithms**
- `GeneralArrayAlgorithms::equals()` — a new public equality helper: strict `===`, except
  that two `NAN` floats are treated as equal to each other (`NAN === NAN` is otherwise
  always `false` in PHP). Shared internally by `contains()`/`remove()`, and called directly
  by `Set::indexOf()` (and, through it, `HashSet::getValuePosition()`/`update()`) — keeping
  every membership-adjacent check on one equality definition so "is this value present" and
  "can this value be removed" can never disagree with each other.

**Docs**
- New README sections for [`HashTable`](README.md#hashtable), [`HashMap`](README.md#hashmap),
  [`Set`](README.md#set), and [`HashSet`](README.md#hashset), plus updated Exceptions, Known
  Quirks & Gotchas, and Project Structure sections.
- `features.md` gained the `IHashTable`/`IHashMap`/`ISet`/`IHashSet` interface shapes and two
  new conventions: bounded generics (`@template T of scalar|object`) for structures whose own
  invariants rule out part of `mixed` up front, and not exposing a structure's internal
  storage through its public contract.

### Changed

- `GeneralArrayAlgorithms::contains()` — parameter type widened from `int|string` to `mixed`,
  making it genuinely generic as its `@template T` docblock already claimed.
- `GeneralArrayAlgorithms::remove()` — now matches elements using the same equality as
  `contains()` (via `equals()`) instead of a separate, plain `===` check.
- `src/index.php` demo entrypoint updated to exercise `HashTable`.

## [v0.3.0] — 2026-08-20

### Added

**Data structures**
- `MinHeap` / `MaxHeap` (`src/DataStructure/Heap/`) — array-backed binary
  heap over a shared `AbstractBinaryHeap`, implementing a new `IHeap`
  contract. Custom-comparator support (`?callable $comparator` taking
  `(mixed $a, mixed $b): int`), automatic capacity growth, `insert()` /
  `peek()` / `extract()` / `isValid()` / `toArray()`.
- `PriorityQueue` / `PriorityQueueNode` (`src/DataStructure/Heap/`) — a new
  `IPriorityQueue` contract; a value/priority wrapper around an internal
  `MaxHeap` or `MinHeap`, selected via the new `PriorityQueueTypeEnum`
  (`Max`/`Min`) constructor argument.

**Algorithms**
- `DijkstraAlgorithm` / `DijkstraAlgorithmDistance`
  (`src/Algorithmes/DijkstraAlgorithm/`) — single-source shortest paths on a
  weighted `Graph`, built on `PriorityQueue(PriorityQueueTypeEnum::Min)`.
  Stateful (construct, call `calculateDistances()`, then
  `findShortestPath()` / `display()`), unlike the rest of `Algorithmes/`.
  This replaces the earlier scaffolding-only `DijkstraAlgorithm` stub (see
  Removed below) with a full implementation and test suite
  (`tests/Unit/Algorithmes/DijkstraAlgorithm/DijkstraAlgorithmTest.php`).

**Docs / project**
- `PathToOnePointO.md` — synthesis doc scoping what "1.0" means for this
  library and sequencing the milestones (M1 tooling, M2 feature
  completeness, M3 API stability, M4 release) to get there.

### Changed

- `Graph::buildFromAdjencyList()` now handles `weight` and `metadata` per
  edge row when building a graph from an adjacency-list array, instead of
  only `destination`.
- `src/index.php` demo entrypoint updated to exercise `MinHeap`/`MaxHeap`,
  `PriorityQueue`, and `DijkstraAlgorithm`.

### Removed

- The original `src/Algorithmes/DijkstraAlgorithm.php` stub (two static
  methods, `computeToEveryNode()` / `computeBetweenTwoNodes()`, that
  validated `isWeighted()` and always returned `[]`) and its companion
  `src/Helpers/Algorythmes/DijkstraAlgorithmTable.php` — superseded by the
  stateful `DijkstraAlgorithm`/`DijkstraAlgorithmDistance` pair above.

## [v0.2.0] — 2026-08-05

### Added

**Algorithms**
- Searching (`ArraySearchAlogorthme`): linear search, ternary search,
  Fibonacci search — rounding out the search algorithm family alongside
  the existing binary/exponential/interpolation/jump search.
- `GraphDirectedCycleDetector` — cycle detection for directed graphs.

**Data structures**
- `Graph`: adjacency matrix support (`getAdjencyMetrix()` /
  `printAdjacencyMatrix()`), plus `IGraph` contract updates to match.

**Docs / project**
- `TODO.md` reconciled against what's actually shipped in `src/`.

### Changed

- `src/index.php` demo entrypoint updated to exercise the newly added
  search algorithms.

## [v0.1.1] — 2026-08-04

### Added

**Algorithms**
- Sorting (`ArraySortAlgorythmes`): merge sort, quick sort.
- `LevenshteinDistance` — edit distance via Wagner-Fischer DP, with
  reconstructed optimal path, plus README coverage.

**Docs / project**
- `CONTRIBUTING.md` — fork/branch workflow and PR expectations.

### Fixed

- Package name/command install instructions corrected.
- Whitespace cleanup.

## [v0.1.0] — 2026-07-21

Initial release.

### Added

**Data structures**
- `SingleLinkedList` (`ILinkedList` contract), immutable/persistent style
  with static factories.
- `DoublyLinkedList` (`IDoublyLinkedList` contract), including
  `insertBefore` / `insertAfter`; made immutable in the same cycle it was
  introduced.
- `ArrayStack` (`IStack` contract).
- `Queue` (`IQueue` contract).
- `Graph` + `GraphNode` + `GraphEdge` (`IGraph` contract) — directed/undirected,
  weighted/unweighted, adjacency-list based.
- Exceptions: `DuplicateNodeException`, `EdgeNotFoundException`,
  `NotFoundException`.
- Centralized `ErrorMessages` constants (moved from the earlier `Contants`
  namespace typo to `Constants`).

**Algorithms**
- Sorting (`ArraySortAlgorythmes`): bubble, selection, insertion.
- Searching (`ArraySearchAlogorthme`): initial implementation (binary,
  exponential, interpolation, jump).
- `SlidingWindow`: fixed-size window traversal.
- `GeneralArrayAlgorithms`: `hasDuplicates`, `contains`.
- Graph traversal: BFS (`GraphBreadthFirstTraversal`), DFS
  (`GraphDepthFirstTraversal`).
- Legacy top-level `SortingAlgorithms` (duplicate selection sort, different
  namespace — carried along from the start).

**Docs / project**
- README, `Graph.md`, `features.md`, `TODO.md`.
- `composer.json` PSR-4 autoloading, PHPUnit test suite (`phpunit.xml`).
