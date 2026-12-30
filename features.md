# Features & Roadmap Specification

This document specifies the conventions every new data structure must follow, the
common interface each one should implement, and a backlog of data structures and
algorithms not yet present in this repo.

It is a planning document, not enforced by CI — use it to keep new work consistent
with what's already here (`SingleLinkedList`, `DoublyLinkedList`, `ArraySortAlgorythmes`,
`ArraySearchAlogorthme`, `SlidingWindow`).

## 1. Conventions for every new data structure

- **Namespace**: `Zack\PhpDsAlgo\DataStructure\<Category>\<Name>`, folder mirrors namespace
  under `src/DataStructure/`. Keep the intentional `Algorythmes`/`Alogorthme` spelling
  only in the algorithms area — data structures use normal spelling.
- **Immutable / persistent style**: private constructor, only reachable through static
  factories (`empty()`, `of(array $values)`, `fromIterable(iterable $values)`,
  `fromNodes(array $nodes)` where nodes make sense). Every mutating-looking method
  (`append`, `insert`, `removeAt`, ...) clones the internal structure and
  returns a **new instance** — never mutate `$this` in place. **No structure uses this
  any more**: the linked lists (`SingleLinkedList`, `DoublyLinkedList`,
  `CircularLinkedList`) were the only ones, and they are now mutable too (changing
  methods return `$this`; they keep the private constructor + static factories).
  Every other structure shipped since (`ArrayStack`, `Queue`/
  `Deque`, `Graph`, `MinHeap`/`MaxHeap`/`PriorityQueue`, `HashTable`/`HashMap`/`HashSet`,
  `BinaryTree`/`BinarySearchTree`) is an ordinary mutable container (`push`/`pop`,
  `enqueue`/`dequeue`, `insert`/`remove`, ... change `$this` directly, most returning it
  for chaining) — see `articles/00-overview.md` §1 for the reasoning. Treat *that* as the
  default for new non-list structures instead of this bullet; reach for the
  clone-and-return pattern specifically when a structure's whole value proposition is
  structural sharing, the way the linked lists' is.
- **Errors**: reuse `Zack\PhpDsAlgo\Constants\ErrorMessages`, throw
  `InvalidArgumentException`. Add new constants there instead of inlining strings
  (`DoublyLinkedList::insert`/`removeByValue` still inline messages in a few spots —
  don't copy that, align with `ErrorMessages` in new code).
- **Iteration**: implement `IteratorAggregate::getIterator()` via a generator, yielding
  nodes (matching current `SingleLinkedList`/`DoublyLinkedList` behavior).
- **Contract**: implement the relevant interface from `src/Contracts/` (see §2). Add a
  new interface per structure shape rather than forcing unrelated structures (e.g. a
  `Stack`) into the linked-list contract.
- **Tests**: add a PHPUnit test class under `tests/Unit/DataStructure/<Category>/<Name>Test.php`
  mirroring `tests/Unit/DataStructure/LinkedList/Single/SingleLinkedListTest.php`. Run with
  `composer test` / `vendor/bin/phpunit`.

## 2. Interface every list-like structure should implement

`ILinkedList` already defines this shape for all three linked lists (singly, circular and
doubly; `IDoublyLinkedList` was merged into it). Use the same method set (names and signatures) for any new **sequential**
structure (circular linked list, skip list, etc.) so they stay interchangeable:

```php
interface ISequentialStructure
{
    // Meta
    public function getLength(): int;

    // Iterator
    public function getIterator(): \Traversable;

    // Insertions
    public function prepend(mixed $value): self;
    public function append(mixed $value): self;
    public function insert(mixed $value, int $index): self;
    public function insertBefore(mixed $target, mixed $value): self;
    public function insertAfter(mixed $target, mixed $value): self;

    // Removal
    public function removeByValue(mixed $value): self;
    public function removeAt(int $index): self;
    public function removeHead(): self;
    public function removeTail(): self;
    public function clear(): self;
    public function clearAndKeepHead(): self;

    // Access
    public function get(int $index): mixed;     // the value, not the node
    public function getTail(): mixed;           // the last value
    public function contains(mixed $value): bool;
    public function indexOf(mixed $value): int;

    // Transformations
    public function reverse(): self;
    public function toArray(): array;           // values

    // Functional
    public function map(callable $fn): self;
    public function filter(callable $fn): self;
    public function reduce(callable $fn, mixed $initial = null): mixed;

    // Static factories (documented, not enforceable in a PHP interface)
    // public static function empty(): self;
    // public static function of(array $values): self;
    // public static function fromIterable(iterable $values): self;
    // public static function fromNodes(array $nodes): self;
}
```

For structures with a fundamentally different shape, define a narrower interface
instead of forcing this one on them:

```php
interface IStack
{
    public function push(mixed $value): self;
    public function pop(): self;
    public function peek(): mixed;
    public function isEmpty(): bool;
    public function getLength(): int;
    public function toArray(): array;
}

interface IQueue
{
    public function enqueue(mixed $value): self;
    public function dequeue(): self;
    public function peek(): mixed;
    public function isEmpty(): bool;
    public function getLength(): int;
    public function toArray(): array;
}

interface IBinaryTree
{
    public function insert(mixed $value): self;
    public function remove(mixed $value): self;
    public function contains(mixed $value): bool;
    public function getRoot(): ?NodeType;
    public function height(): int;

    // Traversals
    public function inOrder(): array;
    public function preOrder(): array;
    public function postOrder(): array;
    public function levelOrder(): array;
}
```

> This sketch predates the real trees landing (see §3 and §5 below) — as
> with the `IStack`/`IQueue` sketches above, it was never rewritten to match
> the shipped shape once implemented. The real contracts now live in
> `src/Contracts/Tree/` (`ITree`, `IBinaryTree`, `IBinarySearchTree`), split
> across a shared `ITree` base plus two mutable classes,
> `Zack\PhpDsAlgo\DataStructure\Tree\BinaryTree` and `BinarySearchTree`
> (`height()` above is `getHeight()` there; `contains`/traversals/`getRoot()`
> live on the shared `ITree`/`AbstractTree`, not duplicated per tree type) —
> see [`articles/16-binary-search-tree.md`](articles/16-binary-search-tree.md)
> for the actual shape.

```php

interface IGraph
{
    public function addNode(mixed $value): self;
    public function addEdge(mixed $from, mixed $to, ?float $weight = null): self;
    public function neighborsOf(mixed $value): array;
    public function bfs(mixed $start): array;
    public function dfs(mixed $start): array;
}

/**
 * @template T
 */
interface IHashTable extends IteratorAggregate, Countable
{
    /** @param T $value, @param int|null $originalIndex */
    public function insert(mixed $value, ?int $originalIndex = null): void;
    /** @param T $value */
    public function delete(mixed $value): bool;
    /** @param T $value */
    public function hasValue(mixed $value): bool;
    /** @param T $oldValue, @param T $newValue */
    public function update(mixed $oldValue, mixed $newValue): bool;
    /** @param T $value, @return array{bucketIndex: int, itemIndex: int, originalIndex: int|null}|false */
    public function getValuePosition(mixed $value): bool|array;
    /** @param T $value, @return T|null */
    public function getValue(mixed $value): mixed;
    /** @return list<T> */
    public function getAllValues(): array;
    public function getSize(): int;
    public function getCapacity(): int;
    public function getLoadFactor(): float;
    public function isEmpty(): bool;
    public function clear(): void;
    public function reset(): void;
    public function resize(): void;
}

/**
 * @template K
 * @template V
 */
interface IHashMap extends IteratorAggregate, Countable
{
    /** @param K $key, @param V $value */
    public function put(mixed $key, mixed $value): void;
    /** @param K $key */
    public function delete(mixed $key): bool;
    /** @param K $key */
    public function hasKey(mixed $key): bool;
    /** @param K $key, @return V|null */
    public function get(mixed $key): mixed;
    public function getSize(): int;
    public function isEmpty(): bool;
    public function clear(): void;
}

/**
 * @template T
 */
interface ISet extends Countable, IteratorAggregate
{
    /** @param T $value */
    public function add(mixed $value): bool;
    /** @param T $value */
    public function contains(mixed $value): bool;
    /** @param T $value */
    public function remove(mixed $value): bool;
    public function clear(): void;
    public function isEmpty(): bool;
    /** @return list<T> */
    public function getAll(): array;
    public function count(): int;
    /** @param ISet<T> $other, @return ISet<T> */
    public function union(ISet $other): ISet;
    /** @param ISet<T> $other, @return ISet<T> */
    public function intersection(ISet $other): ISet;
    /** @param ISet<T> $other, @return ISet<T> */
    public function difference(ISet $other): ISet;
    /** @param ISet<T> $other */
    public function isSubsetOf(ISet $other): bool;
    /** @param ISet<T> $other */
    public function isSupersetOf(ISet $other): bool;
    /** @param ISet<T> $other */
    public function equals(ISet $other): bool;
    /** @return T, @throws OutOfBoundsException */
    public function get(int $index): mixed;
    /** @param T $value, @return int|false */
    public function indexOf(mixed $value): int|false;
    /** @param T $oldValue, @param T $newValue */
    public function update(mixed $oldValue, mixed $newValue): bool;
}

/**
 * @template T of scalar|object
 */
interface IHashSet extends IteratorAggregate, Countable
{
    /** @param T $value */
    public function insert(mixed $value): void;
    /** @param T $value */
    public function delete(mixed $value): bool;
    /** @param T $oldValue, @param T $newValue */
    public function update(mixed $oldValue, mixed $newValue): bool;
    /** @param T $value */
    public function hasValue(mixed $value): bool;
    /** @param T $value, @return array{bucketIndex: int, itemIndex: int}|false */
    public function getValuePosition(mixed $value): bool|array;
    /** @return list<T> */
    public function getAllValues(): array;
    public function getSize(): int;
    public function getCapacity(): int;
    public function getLoadFactor(): float;
    public function isEmpty(): bool;
    public function clear(): void;
    public function reset(): void;
    public function resize(): void;
}
```

`HashTable` and `HashMap` (`src/DataStructure/HashTabe/`, implementing the full `IHashTable`/
`IHashMap` shown above) are this repo's first structures documented with a real `@template`
PHPDoc generic — PHP has no runtime generics, so parameters/returns stay `mixed` in code and
`T`/`K`/`V` only in docblocks. Follow this pattern for any future structure that shouldn't be
pinned to one value type. They're also the first to `extends IteratorAggregate, Countable` at
the *interface* level (not just implement a `getIterator()` method on the class) — do this for
any future iterable structure's contract too, since declaring `getIterator()` without also
`extends IteratorAggregate` is exactly the trap `IGraph`/`Graph` fell into (see the `Graph`
gotcha in the README): `foreach` silently iterates zero times through an interface-typed
reference instead of erroring or calling the method. `Set` (`src/DataStructure/Set/`,
`ISet`) follows both conventions too — `@template T`, `extends Countable, IteratorAggregate`
at the interface level — but is otherwise structurally simpler: array-backed, no hashing, no
resizing, `O(n)` membership via strict `===` comparison rather than `HashTable`'s
`O(1)`-amortized bucket lookup. It's also the one structure so far mixing mutable and pure
method styles on the same class: `add()`/`remove()`/`clear()`/`update()` mutate in place, but
`union()`/`intersection()`/`difference()` are pure and return a new instance — follow whichever
shape actually matches the operation's semantics (a set-algebra result is a new set
mathematically; an insert/remove is a state change) rather than picking one style for the
whole class by default.

`HashSet` (`src/DataStructure/HashTabe/`, `IHashSet`) is `HashTable`'s narrower-typed, hashed
sibling: each bucket is a real `Set` instance rather than a raw array, so `HashSet` gets true
set semantics (a genuine no-op on a duplicate insert) for free from `Set::add()`'s own dedup,
instead of re-implementing it. `@template T of scalar|object` is this repo's first *bounded*
generic (narrower than a bare `@template T`) — reach for a bound like this whenever a
structure's own invariants (here: nothing not hashable to a stable key) rule out part of
`mixed` from the start, rather than accepting anything and throwing deep inside a private
method. Follow `HashSet`'s pattern of hashing objects by `spl_object_id()` (identity) only
when identity, not structural value equality, is what the structure's `===`-based membership
already implies (`HashTable` does the same) — `HashMap` hashes objects by `serialize()` (value) instead, and
both are internally consistent as long as the *hashing* strategy and the *membership* check
(always `===` here) don't contradict each other.

**Don't expose a structure's internal storage through its contract.** `HashTable`/`HashMap`
originally had public `getBucket(int $index)`/`getBuckets()` methods; both were removed after
`HashSet`'s equivalent turned out to let a caller reach in and mutate the live internal `Set`
backing a bucket directly (bypassing the hash function entirely and corrupting the table) —
`HashTable`/`HashMap`'s versions were safer (plain arrays copy on return) but still leaked an
implementation detail (bucket layout) that wasn't part of any structure's actual contract.
`getValuePosition()`/`getKeyPosition()` (which report *where* a value/key landed without
handing back the container it lives in) are the pattern to follow instead, for any future
structure that wants to expose internal placement for debugging/testing without exposing the
container itself.

**A shared, named equality helper beats inlining `===` everywhere a collection needs it.**
`GeneralArrayAlgorithms::equals()` (`src/Algorithmes/GeneralArrayAlgorithms.php`) is strict
comparison with one carve-out: two `NAN` floats count as equal to each other, even though
`NAN === NAN` is `false` in PHP. `Set`/`HashSet`'s `contains()`/`remove()`/`indexOf()` (and,
through `indexOf()`, `getValuePosition()`/`update()`) all call this one function rather than
each writing their own `===` check — the lesson for future collections: decide equality
semantics once, in one named place, and route every membership-adjacent method through it, so
"is this value present" and "can this value be removed" can never quietly disagree with each
other the way they did before this helper existed.

## 3. Missing data structures (backlog)

Immediate / already flagged in code:
- **Doubly linked list**: `insertBefore(NodeType $node, mixed $value)` and
  `insertAfter(NodeType $node, mixed $value)` — flagged in `TODO.md`.
- **Circular linked list** — singly-linked variant **done**
  (`CircularLinkedList`, `src/DataStructure/LinkedList/Single/`, same
  persistent/clone-then-splice pattern as `SingleLinkedList` but the tail's
  `next` wraps back to the head instead of `null`); doubly-linked circular
  variant not yet started.

Also done since this list was last updated, so removed from "not yet started"
below: **Deque** (`Zack\PhpDsAlgo\DataStructure\Queue\Deque`, extends
`Queue`) and **Binary Search Tree** (`Zack\PhpDsAlgo\DataStructure\Tree\BinarySearchTree`,
DSW rebalancing via `balance()`, alongside a plain `BinaryTree` over shared
`AbstractTree`/`BinaryTreeNode` — see the `IBinaryTree` note above and
[`articles/16-binary-search-tree.md`](articles/16-binary-search-tree.md)).

Not yet started:
- **Stack** (array-backed and linked-list-backed)
- **Queue** (array-backed, linked-list-backed, and circular-buffer-backed)
- **Priority Queue / Heap** (min-heap and max-heap)
- **Balanced trees**: AVL tree, Red-Black tree
- **Trie** (prefix tree)
- **Graph** (adjacency list and adjacency matrix, directed/undirected, weighted/unweighted)
- **Disjoint Set / Union-Find** (find/union-by-rank over partitioned sets — not the same
  structure as the plain unique-value `Set`/`ISet` or the hashed `HashSet`/`IHashSet` that
  now exist in `src/DataStructure/Set/` and `src/DataStructure/HashTabe/`)
- **Skip List**
- **Segment Tree** / **Fenwick Tree (Binary Indexed Tree)** — range query structures

## 4. Missing algorithms (backlog)

### Sorting (`ArraySortAlgorythmes` currently has bubble/selection/insertion)
- Merge sort
- Quick sort
- Shell sort
- Counting sort
- Radix sort

Done since this list was last updated: **heap sort** (`heapSort()`, backed
by `MinHeap`) and **bucket sort** (`bucketSort()`, rejects non-`int|float`
elements with `InvalidArgumentException`) — both 100% method/line covered.

### Searching (`ArraySearchAlogorthme` currently has binary/exponential/interpolation/jump)
- Linear search (baseline, useful for unsorted input / comparison benchmarks)
- Ternary search
- Fibonacci search

### Sliding window (`SlidingWindow` currently has fixed-size only)
- Variable-size / dynamic sliding window (grow/shrink based on a predicate)
- Sliding window maximum/minimum (monotonic deque based)

### Recursion / divide & conquer
- Tower of Hanoi
- Merge sort / quick sort (see above — divide & conquer by nature)
- Fast exponentiation (power by squaring)

### Two pointers
- Two-sum on sorted array
- Remove duplicates from sorted array in place
- Container-with-most-water style problems

### Graph algorithms (depends on a `Graph` structure existing first)
- BFS / DFS traversal
- Dijkstra's shortest path
- Bellman-Ford
- A* search
- Topological sort — **done**, `Algorithmes\Graph\TopologicalSort`
- Kruskal's / Prim's minimum spanning tree
- Cycle detection (directed and undirected)

### Dynamic programming
- Fibonacci (memoized vs tabulated, to contrast with naive recursion)
- Longest common subsequence
- Longest increasing subsequence
- 0/1 Knapsack
- Edit distance (Levenshtein)
- Coin change

### String algorithms
- Naive substring search
- Rabin-Karp
- Palindrome checks / longest palindromic substring

Done since this list was last updated: **KMP (Knuth-Morris-Pratt)**
(`Zack\PhpDsAlgo\Algorithmes\Strings\KMP` — `calculateLspTable()` + `run()`,
100% method/line coverage), **Sunday (Quick Search)**
(`Zack\PhpDsAlgo\Algorithmes\Strings\SundayAlgorithm` — `run()`, first match only).

### Backtracking
- N-Queens
- Subsets / permutations / combinations generation
- Sudoku solver

## 5. Suggested next steps (smallest-effort-first)

1. `DoublyLinkedList::insertBefore` / `insertAfter` — closes the open `TODO.md` item,
   reuses the existing clone-then-splice pattern already in the class.
2. `Stack` and `Queue` — small, no new interface shape debate, good next structures.
3. Merge sort / quick sort — natural extensions of `ArraySortAlgorythmes`, reuse
   `AlgorythmesGlobalHelpers::swapValuesOfArray`.
4. ~~Binary Search Tree — first non-linear structure, a good forcing function for the
   `IBinaryTree`-style interface above.~~ **Done** — see §3 above.
