# Path to 1.0

Where `zack965/php-ds-algo` stands and what's actually left before a `v1.0.0`
tag is justified. This is the *synthesis* document — it doesn't re-list every
backlog item already tracked in `TODO.md`/`features.md`; it defines what "done"
means for 1.0 and sequences the smallest set of work that gets there.

_Written 2026-08-08 against commit `74aecb3` (tags up to `v0.2.0`); updated
2026-08-19 to reflect `MinHeap`/`MaxHeap` landing; updated 2026-08-20 to
reflect `PriorityQueue`/`PriorityQueueNode`, `DijkstraAlgorithm`, and
`CHANGELOG.md` landing (tags up to `v0.3.0`); updated again 2026-08-20 to
reflect `HashTable`/`IHashTable` landing; updated once more 2026-08-20 to
reflect `HashMap`/`HashMapNode`/`IHashMap` landing alongside it, plus a bug
pass on both (`put()`/`get()` contract fixes, `-0.0` hashing fix,
`resize()`/`getValuePosition()` added to both interfaces,
`IteratorAggregate`/`Countable` support); updated 2026-08-21 to reflect
`Set`/`ISet` landing (array-backed, no hashing) plus a bug pass on it
(`contains()`/`remove()` inversion fixes, non-mutating `union()`,
deduplicating constructor) and a generics pass on
`GeneralArrayAlgorithms::contains()` (now `mixed`, was `int|string`); updated
2026-08-22 to reflect `HashSet`/`IHashSet` landing (hashed sibling of `Set` —
each bucket is a real `Set`, so it's a true set unlike the bag-like
`HashTable`), `Set` gaining `get()`/`indexOf()`/`update()`, and a bug/cleanup
pass across the hash structures: `GeneralArrayAlgorithms` gained a public,
NaN-aware `equals()` shared by `contains()`/`remove()`/`Set::indexOf()` (a
stored `NAN` could previously be found by `contains()` yet never matched by
`remove()`); `HashSet::update()`'s no-op short-circuit and exception handling
were fixed to use it / to never throw; `HashTable::getBuckets()`'s
index-vs-contents regression was fixed, then `getBucket()`/`getBuckets()`
were removed entirely from `HashTable`/`HashMap`/`HashSet` (they exposed
internal bucket storage — for `HashSet` specifically, exposing the live
internal `Set` per bucket let a caller corrupt the table by mutating it
directly); and `HashTable`/`HashSet::serializeKey()` now explicitly reject
closures (previously silently accepted via an object-identity shortcut that
bypassed `serialize()`'s natural rejection) — `HashMap` already rejected
closure keys correctly, now with an explicit check too; updated 2026-09-12 to
reflect the M2 tree/deque/heap-sort/string-matching gaps closing: `BinaryTree`
(+ `AbstractTree`, `BinaryTreeNode`) and `BinarySearchTree` (DSW rebalancing)
both landed with full test suites, `Deque` and `CircularLinkedList` gained
their test suites too, `heapSort()`/`bucketSort()` (the latter not originally
scoped for M2, gained an `int|float`-only guard) rounded
`ArraySortAlgorythmes` out to 100% method/line coverage, and `KMP` (string
substring search) closed the string-matching gap — see the M2 items below for
details. `Queue`'s `maxCapacity` was redesigned (now defaults to
`PHP_INT_MAX` with real validation, instead of an uninitialized typed
property callers had to remember to set first) since `BinaryTree`/
`AbstractTree`/`BinarySearchTree` all use a bare `new Queue()` internally for
BFS-style traversals. Writing tests for the tree classes surfaced three real
bugs, now fixed (`BinarySearchTree::isValid()` crashing via a
non-nullable-when-it-needed-to-be-nullable parameter; `BinaryTree::isBalanced()`
always returning `false` via a height-vs-imbalance sentinel collision;
`BinaryTree::getDiameter()` off by one edge) — see the M2 tree item below for
the specifics. Also fixed: `src/DataStructure/Tree/BinarryTree.php` /
`IBinarryTree.php` were misspelled filenames declaring correctly-spelled
`BinaryTree`/`IBinaryTree` classes inside, a PSR-4 mismatch that made both
completely unreachable via normal autoloading — renamed to match, no code
changed. And `src/SortingAlgorithms.php` (M1 below) is confirmed gone, along
with the `tests/Unit/SortingAlgorithmsTest.php` that had been orphaned
re-testing already-covered methods after it was deleted._

## Where it stands today

- 1167 tests / 1975 assertions, all green, but **7 PHPUnit deprecations**
  (unchanged from before — still M1 work, see below).
- Data structures: `SingleLinkedList`, `DoublyLinkedList` (full parity, incl.
  insert-before/after), `ArrayStack`, `Queue`, `Graph` (directed/undirected,
  weighted/unweighted, adjacency list + matrix), `MinHeap`/`MaxHeap` (array-backed
  binary heap over `AbstractBinaryHeap` + `IHeap`, custom-comparator support),
  `PriorityQueue`/`PriorityQueueNode` (`IPriorityQueue` contract, backed by
  either a `MaxHeap` or `MinHeap` per a required `PriorityQueueTypeEnum`
  constructor argument — value/priority wrapper), `HashTable` and `HashMap`
  (`IHashTable`/`IHashMap` contracts, `src/DataStructure/HashTabe/` — separate
  chaining, generic over any hashable value/key via `@template T`/`K, V`,
  auto-resize past a 0.7 load factor, both implement `IteratorAggregate` and
  `Countable`, 100% method/line coverage; see M2 below), `Set`
  (`ISet` contract, `src/DataStructure/Set/` — array-backed, no hashing,
  `O(n)` strict-comparison membership; set-algebra methods
  `union`/`intersection`/`difference`/`isSubsetOf`/`isSupersetOf`/`equals`
  plus indexed access `get`/`indexOf`/`update`, with
  `union`/`intersection`/`difference` pure and the rest of the class
  mutable; 100% method/line coverage; not part of the curated M2 list below
  — a small extra alongside `HashTable`/`HashMap`, see
  [`articles/15-set.md`](articles/15-set.md)), and `HashSet` (`IHashSet`
  contract, `src/DataStructure/HashTabe/` — `Set`'s hashed sibling: each
  bucket is a real `Set` instance rather than a raw array, giving it genuine
  set semantics unlike the bag-like `HashTable`; narrower `@template T of
  scalar|object` bound than `HashTable`/`HashMap`'s bare `@template T`;
  objects hashed by `spl_object_id()` — identity — rather than `serialize()`
  — value; shares `Set`'s NaN-equal-to-NaN carve-out so a stored `NAN` stays
  reliably findable *and* removable; `update()` never throws, returning
  `false`/`true` instead for an unhashable value or a no-op rename;
  deliberately has no `getBucket()`/`getBuckets()`, unlike `HashTable`/
  `HashMap` where those existed and were removed — see below), `Deque`
  (extends `Queue`, `IDeque` contract; see M2 below), `CircularLinkedList`
  (`src/DataStructure/LinkedList/Single/` — same persistent/clone-then-splice
  pattern as `SingleLinkedList`, but the tail's `next` wraps back to the
  head; 90.62% method / 99.07% line coverage), and the tree family —
  `BinaryTree`/`BinarySearchTree` over shared `AbstractTree`/`BinaryTreeNode`
  (mutable, not persistent, unlike the linked lists; see M2 below).
- Algorithms: sorting (bubble/selection/insertion/merge/quick/heap/bucket —
  the last two closing the M2 heap-sort gap and rejecting non-`int|float`
  input respectively, see M2 below), searching
  (binary/exponential/interpolation/jump/linear/ternary/fibonacci/hashing), fixed-size
  sliding window, BFS/DFS, topological sort, directed-graph cycle detection, Levenshtein
  distance, Dijkstra's shortest path (`DijkstraAlgorithm`/
  `DijkstraAlgorithmDistance`, `src/Algorithmes/Graph/DijkstraAlgorithm/`, stateful
  — the one exception to the static-utility shape the rest of `Algorithmes/`
  uses — built on `PriorityQueue(PriorityQueueTypeEnum::Min)`, see M2 below),
  `GeneralArrayAlgorithms` (`hasDuplicates`/`contains`/`remove`/`equals` —
  `contains`/`remove` are fully generic (`mixed`/`@template T`); `equals()`
  is a public, NaN-aware equality helper (strict `===`, except two `NAN`
  floats compare equal) shared by `contains()`/`remove()` internally and
  called directly by `Set::indexOf()`/`HashSet::update()`, used throughout
  `Set`/`HashSet`), and KMP substring search (`Strings\KMP`,
  `calculateLspTable()` + `run()`, 100% method/line coverage; see M2 below).
- Docs are already strong: 60KB+ README, `CONTRIBUTING.md`, `Graph.md`,
  `features.md` (conventions + backlog), `TODO.md` (ranked backlog), and a
  16-article `articles/` walkthrough series (`00-overview.md` through
  `15-set.md`, including [`12-dijkstra.md`](articles/12-dijkstra.md),
  [`13-heap.md`](articles/13-heap.md), and [`15-set.md`](articles/15-set.md)
  — `HashSet` is documented in the README under
  [HashSet](README.md#hashset) but doesn't yet have its own dedicated
  article, unlike every other structure landed so far).
- **No CI** — nothing runs `composer test` on push/PR. No static analysis
  (phpstan/psalm), no linter.
- Legacy duplicate `src/SortingAlgorithms.php` still shipping alongside the
  canonical `Algorithmes\ArraySortAlgorythmes`.
- `CHANGELOG.md` now exists (Keep a Changelog format, backfilled through
  `v0.1.0`, kept in sync with the per-version files under `changelogs/` —
  see M3), but there's still no explicit semver/BC policy stated in the
  README.

This lines up with `rating.md`'s self-assessment (8/10): the gap to 1.0 is
**tooling and API-stability discipline**, not raw feature count. `TODO.md`'s
backlog (tries, AVL/Red-Black trees, skip lists, segment trees, most of
DP/string/backtracking) is effectively open-ended — treating "1.0" as
"implement everything in the backlog" means it never ships. Scope it instead.

## What "1.0" should mean here

For a library (not an app), 1.0 is a promise: *the public API is stable and
won't break without a major version bump, and what's shipped is trustworthy*.
Concretely:

1. **CI enforces the test suite on every push/PR** — no more "works on my
   machine." This is the single highest-leverage gap per `rating.md`.
2. **Zero warnings/deprecations** from `composer test`.
3. **No known-dead or duplicate code** in the public surface (`SortingAlgorithms.php`).
4. **Coverage gaps closed** on everything already shipped (100% method
   coverage, not just line coverage).
5. **The obvious category gaps closed** — as of 2026-08-08 every shipped
   structure was linear (lists/stack/queue) plus one graph, and every
   algorithm family except Levenshtein was array sorting/searching: no tree,
   no heap, no hash table, no shortest-path algorithm, no DP beyond one
   edit-distance example, no string-matching algorithm. Heap, shortest-path
   (Dijkstra), hash table, tree, deque, heap sort, and string-matching are
   topological sort are now closed (see M2 below); DP remains the gap. Those are
   the structures/algorithms anyone evaluating a "data structures and
   algorithms" library checks for first — see the curated list in M2 below.
6. **A documented BC/versioning policy** (`CHANGELOG.md` + a stated semver
   commitment in the README) so 1.0 actually means something to consumers.
7. Everything past the M2 list (tries, balanced trees, skip lists,
   segment/Fenwick trees, the rest of DP/string/backtracking) is real and
   valuable but is **post-1.0 scope** — a `v1.x` roadmap, not a 1.0 blocker.

## Milestones

### M1 — Tooling & hygiene (blocking, do first)

- [ ] Add `.github/workflows/ci.yml`: `composer install`, `composer test`,
      `composer validate --no-check-all --strict`, `php -l` over `src/`.
      Matrix at least the PHP version(s) `composer.json` claims to support.
- [ ] Fix the 7 PHPUnit deprecations so `composer test` is clean.
- [x] Resolve `src/SortingAlgorithms.php`: either delete it (it's a pure
      duplicate of `ArraySortAlgorythmes`'s selection sort) or mark it
      `@deprecated` with a `trigger_error(E_USER_DEPRECATED)` and a removal
      note in the new `CHANGELOG.md`. Deleting is cleaner pre-1.0 since no BC
      promise exists yet — do it now rather than carry it into 1.0. **Done**
      — the file itself is gone; `tests/Unit/SortingAlgorithmsTest.php` (an
      orphaned duplicate left re-testing `ArraySortAlgorythmes::selectionSort()`
      and `AlgorythmesGlobalHelpers::swapValuesOfArray()`, both already
      covered by their own test files) was deleted alongside it.
- [ ] Add `phpstan` (or `psalm`) at a reasonable level, wire it into CI.
- [ ] Close the method-coverage gaps flagged in the last coverage run:
      `GraphDirectedCycleDetector` (50% methods), `DoublyLinkedList` /
      `SingleLinkedList` (~90% methods), `LevenshteinDistance` (88.9% methods),
      `DijkstraAlgorithm` (40% methods — `display()` untested, plus an
      untested branch each in `calculateDistances()` and
      `findShortestPath()`; see `articles/12-dijkstra.md`), `HashSet`
      (94.74% methods — `serializeKey()`'s outer `catch (\Throwable $e)`
      around `serialize()` is untested; likely unreachable in practice, same
      as the other defensive guards flagged in the README's Known Quirks
      section, since every non-serializable type — `null`, arrays,
      resources, closures — is already rejected explicitly before
      `serialize()` is ever called).

### M2 — Feature completeness (blocking)

Not "implement the whole backlog" — a small, deliberately curated set that
rounds out the categories a "data structures and algorithms" library is
expected to cover at all. As of 2026-08-08 every shipped structure was linear
(lists, stack, queue) plus one graph, and every shipped algorithm family
except Levenshtein was array-sorting/searching — too narrow a slice to call
1.0. Each item below closes a category gap, not just adds volume; the heap
item is now done (see below), the rest of this list is still open:

**Data structures**

- [x] **Binary Search Tree** — `TODO.md` #6, `features.md` §2's `IBinaryTree`
      contract (insert/remove/contains, height, in/pre/post/level-order
      traversals). The first non-linear structure besides `Graph`. **Done**
      — landed as a *mutable* tree, not the clone-then-splice persistent
      pattern the linked lists use (each node's children are set in place;
      `insert()`/`remove()`/`balance()` mutate and return `$this`, matching
      `ArrayStack`/`Queue`/`Graph`/the heaps rather than `SingleLinkedList`).
      Two classes share one base: `BinarySearchTree` (`min`/`max`,
      `predecessor`/`successor`, `floor`/`ceiling`/`findClosest`,
      `rangeSearch`/`countInRange`, `kthSmallest`/`kthLargest`,
      `lowestCommonAncestor`, `isValid()`, and `balance()` — a genuine
      Day-Stout-Warren rebalance, not AVL rotation) and a plain
      `BinaryTree` (level-order `insert()`/`remove()`/`search()`,
      `isFull()`/`isComplete()`/`isPerfect()`/`isBalanced()`,
      `getDiameter()`), both extending shared `AbstractTree`
      (`getHeight()`/`contains()`/`levelOrder()`/`toArray()`/`getIterator()`
      — in-order — /`count()`) over a plain `BinaryTreeNode`.
      `src/DataStructure/Tree/`, `tests/Unit/DataStructure/Tree/`. 82.76%
      method / 95.45% line coverage on `BinarySearchTree`, 72.22%/95.91% on
      `BinaryTree`, 100%/100% on `BinaryTreeNode` (the AbstractTree gap is
      almost entirely a commented-out array-based constructor and its two
      helpers, dead code with no live caller). Two blocking issues surfaced
      while writing that test suite, both fixed:
      1. The plain-tree files were misspelled (`BinarryTree.php`,
         `IBinarryTree.php`) while declaring correctly-spelled
         `BinaryTree`/`IBinaryTree` classes — a PSR-4 mismatch that made
         both entirely unreachable via normal autoloading. Renamed to match;
         no code inside changed.
      2. Every BFS-based method across `AbstractTree` (`contains()`,
         `levelOrder()`) and both tree classes (`BinarySearchTree::min()`/
         `max()`; `BinaryTree::isComplete()`/`insert()`/`remove()`/`search()`)
         built a bare `new Queue()` and called `enqueue()` on it without
         ever setting a capacity — crashing on `Queue`'s previously
         uninitialized-by-default `$maxCapacity`. Fixed by giving `Queue` a
         `PHP_INT_MAX` default (see "Where it stands today" above), not by
         patching each of the 8 call sites individually.

      Three further, purely logical bugs were found and fixed along the way:
      `BinarySearchTree::isValid()` crashed with a `TypeError` on any
      non-empty tree (its private `inOrderCheck()` helper was missing the
      `?` on an otherwise-nullable parameter, yet was always first called
      with a leaf's `null` child — every sibling recursive helper in the
      class has the `?`, this one didn't); `BinaryTree::isBalanced()` always
      returned `false` (its balance-checking recursion used one value to
      mean both "this child is empty" and "an imbalance was found
      downstream," so a leaf's two empty children looked identical to a
      detected imbalance and that false signal propagated to the root); and
      `BinaryTree::getDiameter()` was off by one edge (the diameter-through-a-node
      formula needed `leftHeight + rightHeight + 2`, not `+ 1`, once
      reconciled against the height-return convention it shares with
      `AbstractTree::getNodeHeight()`). Documented in the README and a new
      [`articles/16-binary-search-tree.md`](articles/16-binary-search-tree.md).
- [x] **Binary Heap / Priority Queue** (min- and max-heap) — every algorithms
      book pairs this with BST and with Dijkstra below; also unblocks heap
      sort. `src/DataStructure/Heap/`. **Done** — `AbstractBinaryHeap` +
      `MinHeap`/`MaxHeap`, `IHeap` contract, custom-comparator support, plus a
      dedicated `PriorityQueue`/`PriorityQueueNode` (`IPriorityQueue`
      contract, backed by either heap via a required `PriorityQueueTypeEnum`
      constructor argument — value/priority wrapper) on top, tests in
      `tests/Unit/DataStructure/Heap/`, documented in the README and
      `articles/13-heap.md`. Heap sort itself (below) is still open.
- [x] **Hash Table / Hash Map** — the single most conspicuous absence for a
      "data structures" library; pick one collision strategy (chaining is the
      simpler fit for this codebase's style) and document the choice.
      **Done** — both a `HashTable` (hash *set* — values act as their own
      keys) and a proper key-value `HashMap`/`HashMapNode`, sharing one
      `src/DataStructure/HashTabe/` folder and hashing approach
      (`IHashTable`/`IHashMap` contracts; the folder name is a genuine typo,
      not one of the intentional `Algorythmes`-style misspellings), separate
      chaining via `xxh3`-hashed buckets, auto-resize (doubles capacity) once
      the load factor exceeds 0.7. Documented generically (`@template T` /
      `@template K, V`) — strings hash directly, other scalars/null/arrays/
      objects via `serialize()`, except that `HashTable` hashes objects by
      `spl_object_id()` (with `-0.0` canonicalized to `0.0` so it
      matches PHP's `-0.0 === 0.0`), closures/resources rejected with
      `InvalidArgumentException` as *keys*/`HashTable` values (a `HashMap`
      *value* has no such restriction — only keys are hashed); membership
      checks are always strict `===`, independent of how a value hashes.
      Both implement `IteratorAggregate`/`Countable` (`foreach`/`count()`).
      `HashMap::put()` upserts (insert-or-replace); `update()` is the
      must-already-exist counterpart; `get()` returns `null` for a missing
      key rather than throwing. A follow-up bug pass fixed `put()`
      throwing instead of replacing, `get()` throwing instead of returning
      `null`, and the `-0.0` hashing mismatch, and closed two
      interface/implementation gaps (`resize()` missing from `IHashTable`,
      `resize()`/`getValuePosition()` missing from `IHashMap`). A second
      follow-up pass fixed `HashTable::getBuckets()` briefly regressing to
      return bucket *contents* instead of indices, then removed
      `getBucket()`/`getBuckets()` from both classes entirely (they leaked
      internal bucket storage — `getValuePosition()`/`getKeyPosition()`
      still report bucket placement without exposing the bucket itself), and
      fixed `HashTable::serializeKey()` silently accepting closures (an
      object-identity shortcut bypassed `serialize()`'s natural rejection;
      `HashMap` already rejected closure keys correctly, but gained an
      explicit check too for a clearer error message). Tests in
      `tests/Unit/DataStructure/HashTabe/{HashTableTest,HashMapTest}.php`,
      100% method/line coverage on all three classes, documented in the
      README under [HashTable](README.md#hashtable) and
      [HashMap](README.md#hashmap), and in
      [`articles/14-hashtable-hashmap.md`](articles/14-hashtable-hashmap.md).
      `HashSet` (`src/DataStructure/HashTabe/`, `IHashSet`) later joined
      alongside these two as `Set`'s hashed sibling — see the "Where it
      stands today" entry above; not part of this curated M2 item, a small
      extra the same way `Set` was.
- [x] **Deque** (double-ended queue) — new `IDeque` contract per `TODO.md`
      #5; completes the queue family and gives a real backing for
      `IQueue::isFull()`-style bounded variants later. **Done** — extends
      `Queue`, adding `enqueueFront()` (unlike inherited `enqueue()`, doesn't
      check `isFull()`) and `dequeueTail()` (unlike inherited `dequeue()`,
      returns `null` instead of throwing on empty — `array_pop()`'s own
      behavior on an empty array). `src/DataStructure/Queue/Deque.php`,
      `tests/Unit/DataStructure/Queue/DequeTest.php`, 100% method/line
      coverage, documented in the README and
      [`articles/04-queue.md`](articles/04-queue.md).

**Algorithms**

- [x] **Heap sort** — natural pairing now that the heap exists; extends
      `ArraySortAlgorythmes`. **Done** — `ArraySortAlgorythmes::heapSort()`,
      backed by `MinHeap`. 100% method/line coverage across the whole class
      (see the bucket sort entry below and the M1 note above).
- [x] **Dijkstra's shortest path** on `Graph` — BFS/DFS and cycle detection
      exist but couldn't answer "shortest path," one of the two questions
      people reach for a graph library to answer. **Done** —
      `DijkstraAlgorithm`/`DijkstraAlgorithmDistance`
      (`src/Algorithmes/Graph/DijkstraAlgorithm/`), built on
      `PriorityQueue(PriorityQueueTypeEnum::Min)` (its second real use after
      the heap itself), stateful unlike the rest of `Algorithmes/` (construct,
      call `calculateDistances()`, then `findShortestPath()`/`display()`),
      documented in the README and
      [`articles/12-dijkstra.md`](articles/12-dijkstra.md). Method coverage
      is 2/5 (40%) — `display()` and a couple of branches in
      `calculateDistances()`/`findShortestPath()` are untested; folded into
      the M1 coverage bullet above.
- [x] **Topological sort** on `Graph` — "valid build order" is the other
      question people reach for a graph library to answer. **Done** —
      `Zack\PhpDsAlgo\Algorithmes\Graph\TopologicalSort::run()`, DFS
      finish-order with an explicit stack (iterative, so deep chains can't
      overflow) and a three-state `NodeState`, throwing `RuntimeException`
      for undirected or cyclic graphs. 100% method/line coverage (17 tests).
      Documented in the README and
      [`articles/18-topological-sort.md`](articles/18-topological-sort.md).
- [ ] **One DP algorithm beyond edit distance** — 0/1 knapsack or LCS,
      whichever is smaller to implement well; proves DP is a supported
      category, not a one-off next to `LevenshteinDistance`.
- [x] **One string algorithm** — KMP substring search; the other conspicuous
      category gap (searching currently only covers array search). **Done**
      — `Zack\PhpDsAlgo\Algorithmes\Strings\KMP`, `calculateLspTable()` plus
      `run()`, 100% method/line coverage, documented in the README and a new
      [`articles/17-kmp.md`](articles/17-kmp.md).

  Not part of this curated M2 list, but shipped alongside it while
  `ArraySortAlgorythmes` was being brought to 100% coverage anyway:
  **bucket sort** (`bucketSort()`) — rejects any element that isn't `int`
  or `float` with `InvalidArgumentException` (checked up front, before any
  bucketing work runs).

Follow existing conventions for all of the above: immutable/static-factory
style where a data structure, `ErrorMessages` constants for errors, contracts
per `features.md` §2, tests mirroring existing `tests/Unit/` layout.

Linked-list-backed Stack/Queue and circular-buffer queue (`TODO.md` #1–2) are
good next structures but genuinely not 1.0-blocking — they're re-implementations
of a shape (`IStack`/`IQueue`) already proven, not a new capability. Leave
those in the `v1.x` roadmap below.

### M3 — API stability contract (blocking)

- [x] Add `CHANGELOG.md` (Keep a Changelog format), backfill entries for
      `v0.1.0`/`v0.1.1`/`v0.2.0` from `git log`, going forward every release
      gets an entry. **Done** — root `CHANGELOG.md` now covers `v0.1.0`
      through `v0.3.0` as a single aggregate file, kept in sync with the
      existing `changelogs/*.md` per-version files (still live, gets a new
      file each release too).
- [ ] State a semver policy in the README: what counts as breaking for a
      library like this (removing/renaming a public method, changing a
      contract's shape, changing thrown-exception types) vs. non-breaking
      (adding a new structure/algorithm, adding an optional parameter).
- [ ] Do one pass reconciling `features.md` §5 ("Suggested next steps") —
      `TODO.md` already flags this as stale; fix it as part of this milestone
      since both docs need to agree before calling docs "done."

### M4 — Release

- [ ] Final `composer test` + CI green on `main`.
- [ ] Bump `composer.json` if it carries a version field; confirm Packagist
      picks up the tag.
- [ ] Tag `v1.0.0`, push, confirm it publishes on Packagist
      (packagist.org/packages/zack965/php-ds-algo).
- [ ] Update README badges (build status once CI exists, Packagist version).

## Suggested order

M1 → M2 → M3 → M4. M1 is pure risk-reduction and has no dependency on
anything else — do it first regardless of what else happens. M2 is the one
piece of new code on the critical path; everything else is process/docs.

## Explicitly out of scope for 1.0 (the `v1.x` roadmap)

Pulled forward from `TODO.md`/`features.md` so this doc doesn't duplicate
them — they remain valid, ranked backlog for *after* 1.0 ships:

- Linked-list-backed Stack/Queue, circular-buffer queue.
- Additional sorts (shell, counting, radix) — heap sort and bucket sort both
  shipped alongside M2 (bucket sort wasn't originally scoped for M2 either,
  see above).
- Dynamic/variable-size sliding window, monotonic-deque min/max window.
- Undirected-graph cycle detection, Bellman-Ford, Kruskal's/Prim's MST, A*
  — topological sort and Dijkstra were in M2 and are now done, see above.
- Trie, Union-Find/Disjoint Set, AVL tree, Red-Black tree, Skip List,
  Segment Tree/Fenwick Tree — Hash Table was moved into M2 and is now done,
  see above. (A plain unique-value `Set` and its hashed sibling `HashSet`
  also landed outside M2, see above — neither is the same structure as
  Union-Find/Disjoint Set, which is still open.)
- Remainder of the DP family (memoized/tabulated Fibonacci, LIS, coin change
  — one of knapsack/LCS moved into M2), remainder of string algorithms
  (Rabin-Karp, palindrome family — KMP moved into M2), backtracking
  (N-Queens, subsets/permutations/combinations, Sudoku).

Keep ranking and re-deriving that list in `TODO.md` as work lands — this
document's job is only to draw the 1.0 line, not to own the long-term backlog.
