# Path to a stable 1.0

What to **add**, **update** and **delete** so every data structure and algorithm is stable, and
the order to do it in. Only open work is listed.

**Legend:** ⚠ = breaking change. Do it **before** `1.0.0`, because after 1.0 it needs `2.0`.
Everything without ⚠ can also land in a `1.x` release.

**What "stable 1.0" means here:**
1. Every public class has a settled, documented contract (like the linked lists now).
2. No known bugs, no silent wrong results, and no echo/print in library code.
3. 100% method coverage on shipped classes. CI runs tests and PHPStan on every push.
4. A semver policy in the README, and `CHANGELOG.md` kept in sync.

Out of scope for 1.0: `AVLTree` (stays excluded; don't ship it as public API).

---

## Phase 1 — Packaging & tooling

| Action | What | Why |
|---|---|---|
| Delete | `src/index.php` (scratch script) | It ships inside the PSR-4 root `src/` to every user |
| Add | `.gitattributes` with `export-ignore` for `tests/`, `articles/`, `stablize/`, `plans/`, `*.md` working notes, `phpstan*`, `phpunit.xml` | Smaller, cleaner Packagist download |
| Add | `.github/workflows/ci.yml`: `composer validate --strict`, `composer test`, `composer stan`, `php -l src` on a PHP version matrix | Nothing runs the suite on push today |
| Update | Pick the PHP matrix: PHPUnit 13 needs PHP 8.4, the library claims 8.1 → test 8.1–8.4 with a PHPUnit version per PHP, or raise the minimum | The claimed minimum is never tested |
| Update | Fix the last PHPStan error (`RunLengthEncoding.php:132`, see Phase 3) and work the 37 `phpstan-baseline.neon` entries down to 0 | Baseline entries are hidden type problems |
| Add | `<ini name="memory_limit" value="512M"/>` in `phpunit.xml` | A runaway regression fails instead of eating all memory |

---

## Phase 2 — Data structures

### Linked lists (`SingleLinkedList`, `CircularLinkedList`, `DoublyLinkedList`)

Stable. Remaining polish is in `stablize/DS/stabilizeLinkedList.md` §1–§2. For 1.0 add
`Countable` (see Phase 4) and, ideally, Doubly backward iteration.

### `Graph` / `GraphNode` / `GraphEdge`

| Action | What | Why |
|---|---|---|
| ⚠ Update | **Undirected `addEdge()` must add both directions** | Today `new Graph(directed: false)` + `addEdge('A','B')` leaves `B` with no neighbor, so BFS from `B` never reaches `A`; yet `removeEdge()` removes both directions. "Undirected" doesn't work |
| ⚠ Update | `IGraph` (or `Graph`) implements `IteratorAggregate` | `getIterator()` exists, but `foreach ($graph …)` silently runs 0 times |
| ⚠ Update/Delete | `display()` and `printAdjacencyMatrix()` echo to stdout → return a `string` (`toString()`/`__toString()`), or delete them | A library must not print |
| ⚠ Decide | `addEdge()` returns `GraphEdge` while `addNode()`/`removeNode()` return `$this` and `removeEdge()` returns `void` | Pick one style for all mutators |
| ⚠ Decide | Duplicate edges (`A→B` twice) and self-loops: allowed or rejected? Then test it | Undefined today |
| ⚠ Decide | `getNodesCount()` vs `count()` elsewhere (Phase 4) | Naming consistency |
| Delete | The unreachable guard in `removeNode()` | Dead code (README "Known Quirks") |
| Add | Tests for every decision above, especially undirected graphs in BFS/DFS/Dijkstra | The undirected bug went unnoticed |

### `MinHeap` / `MaxHeap` / `AbstractBinaryHeap`

| Action | What | Why |
|---|---|---|
| ⚠ Update | `heapifyDown()` compares the comparator result with `=== -1` / `== -1` → use `< 0` | `fn($a, $b) => $a - $b` gives a wrong order today (`[1,2,8,7,5,3,9]`) |
| ⚠ Decide | `buildHeap()`, `ensureCapacity()`, `isValid()`, `getCapacity()` are public internals → make them `protected`, or document them as API | Public API should be the heap, not its storage |
| Delete/Add | `hasChildren()` is never called: delete it, or test it | 90% method coverage |
| Add | Implement `Countable` (`count()` = `size()`), see Phase 4 | `count($heap)` fails today |
| Add | Regression test with a non-`-1/0/1` comparator; remove the README quirk | |

### `PriorityQueue` / `PriorityQueueNode`

| Action | What | Why |
|---|---|---|
| ⚠ Decide | `extract()`/`peek()` return the `PriorityQueueNode` wrapper, not the value. Return the value (and add `extractWithPriority()`), or keep and document | Same "internal node leaks" question the linked lists answered |
| ⚠ Decide | Equal priorities come out in arbitrary order (`x, y, z` → `x, z, y`). Make it FIFO (an insertion counter as a tie-breaker), or document it as unstable | Users expect a queue to be FIFO on ties |
| Update | Add return types to `peek()`/`extract()` (today `mixed` with no PHPDoc) | |
| Add | `Countable`, see Phase 4 | |

### `Queue` / `Deque`

| Action | What | Why |
|---|---|---|
| ⚠ Update | `Queue::front()`/`rear()` throw on empty, as `IQueue` already promises | Today: an "undefined array key" warning and `null` |
| ⚠ Update | `Queue::__construct()` reindexes with `array_values()` | `new Queue([5 => 'a'])` breaks `front()`/`rear()` |
| ⚠ Update | `Deque::enqueueFront()` checks `isFull()` like `enqueue()` | Today it overfills a bounded deque |
| ⚠ Update | `Deque::dequeueTail()` throws on empty like `dequeue()` | Today it returns `null` |
| Add | Regression tests; remove the three README quirks | |

### `ArrayStack`

No open issue. Check it against the shared naming/`Countable` rules in Phase 4.

### `HashTable` / `HashMap` / `HashSet` (`HashTabe/`, misspelling kept on purpose)

| Action | What | Why |
|---|---|---|
| Delete/Add | The unreachable `catch (\Throwable)` around `serialize()` in `serializeKey()`: delete it, or test it | 94–96% method coverage |
| Add (optional) | `HashMap::getOrDefault($key, $default)` | `get()` returns `null` both for a missing key and for a stored `null` |
| ⚠ Decide | `getSize()` duplicates `count()` → keep one (Phase 4) | |
| Update | Docs: `HashTable` is a bag (duplicates allowed), not a key-value table; say so in the class docblock | The name suggests otherwise |

### `Set`

| Action | What | Why |
|---|---|---|
| Add | Tests for `get()` and `update()` (both untested) | 88.9% methods / 84.9% lines |
| ⚠ Decide | `getAll()` vs `toArray()` used by every other structure | Naming consistency (Phase 4) |

### `BinaryTree` / `BinarySearchTree` / `AbstractTree` / `BinaryTreeNode`

| Action | What | Why |
|---|---|---|
| ⚠ Update | Stop returning internal nodes: `getRoot()`, `search()`, `min()`, `max()`, `predecessor()`, `successor()`, `lowestCommonAncestor()` return `BinaryTreeNode` → return values (`contains()` for search), like `floor()`/`ceiling()`/`kthSmallest()` already do | A caller can re-link nodes and break BST order; same fix as the linked lists |
| Delete | `AbstractTree`'s commented-out array constructor and its unused helpers `buildNodes()`, `connectNodes()`, `getLeftChildIndex()`, `getRightChildIndex()`, `getParentIndex()`, `hasOneChild()`, `hasTwoChildren()` | Dead code; it's why `AbstractTree` is at 66.7% coverage |
| Add | Tests for the uncovered `BinaryTree` (72%) and `BinarySearchTree` (83%) methods, on empty and one-node trees | Coverage is where the last three tree bugs were found |
| ⚠ Decide | `getIterator()` is in-order while `toArray()` is level-order | Same structure, two orders; pick one, or rename `toArray()` → keep only `levelOrder()` |
| Update | Clear the `IBinaryTree`/`IBinarySearchTree` entries in `phpstan-baseline.neon` | |

---

## Phase 3 — Algorithms

### Graph algorithms

| Action | What | Why |
|---|---|---|
| ⚠ Update | `DijkstraAlgorithm`: stateful object + `display()` that echoes → a static `run(IGraph, $source)` returning a result object (distances + `pathTo($target)`), with return types | Matches every other algorithm; no printing |
| ⚠ Update | `DijkstraAlgorithm`: throw on a negative edge weight | Dijkstra is wrong with negative weights; today it's silent |
| Add | Dijkstra tests: unreachable target, source = target, disconnected graph, zero weights, undirected graph | 40% method coverage |
| ⚠ Update | Move `GraphDirectedCycleDetector` from `Algorithmes\` to `Algorithmes\Graph\` | All other graph algorithms live there |
| Add | `GraphDirectedCycleDetector` tests for the uncovered method and for undirected input (throw, like `TopologicalSort`) | 50% method coverage |
| Add | BFS/DFS tests on undirected graphs (after the `addEdge()` fix) | |

### Searching (`ArraySearchAlogorthme`, misspelling kept on purpose)

| Action | What | Why |
|---|---|---|
| ⚠ Update | Public signatures expose recursion state: `binarySearch($nums, $target, $start, $end)`, `jumpSearch(…, $jumpSize, $start, $end, $jumpIndex)`, `interpolationSearchRecursive(…, $low, $high)` → public `xSearch(array $data, $target): int`, recursion in `private` helpers | Callers must pass internal indexes today |
| ⚠ Update | One "not found" rule for all searches: return `-1` (`linearSearch()` returns `int|string` keys) | Same rule as `indexOf()` |
| Update | Method names `TernarySearchAlgorythme`, `FibonacciSearchALgorythme`, `exponentialSearchImplementation` → `ternarySearch`, `fibonacciSearch`, `exponentialSearch` | Readability; case-only renames are free (PHP method names are case-insensitive), real renames are ⚠ |
| Add | Test the uncovered method | 88.9% method coverage |
| Update | README: the "interpolation float index" quirk is fixed (the `(int)` cast) → remove it | Stale |

### Sorting (`ArraySortAlgorythmes`)

| Action | What | Why |
|---|---|---|
| Update | `QuickSOrt`/`MergeSort` → `quickSort`/`mergeSort` (case-only, not breaking) | Consistency |
| Delete | The commented-out `selectionSort()` block | Dead code |
| Add | One property test: every sort equals PHP's `sort()` on random arrays (empty, one value, duplicates, sorted, reversed, negatives, floats) | Guards all seven sorts at once |
| Decide | Comparator support (`?callable $comparator`) for the comparison sorts | Can be added in 1.x without breaking |

### Strings (`Algorithmes\Strings\`)

| Action | What | Why |
|---|---|---|
| ⚠ Update | Align the three substring searches. Today `KMP::run()` → `int[]`, `NaiveAlgorithmPatternSearch::run()` → `[{start_index, end_index}]`, `RabinKarpAlgorithm::run()` → first `int`. Recommended: all return `list<int>` of start indexes | They solve the same problem and should be swappable |
| ⚠ Update | Align edge cases: empty pattern (`[]` / throws / `0`) and pattern longer than text (`[]` / throws / throws). Recommended: both return `[]` | |
| Update | `RabinKarpAlgorithm` hashes with `AsciString` (a–z only): every other byte hashes to 0, so most windows collide and it degrades to naive search → use `ord()` | Correct by luck, slow in practice |
| Delete | `Helpers\Algorythmes\AsciString` once Rabin-Karp uses `ord()` (its only user) | `ord()` covers every byte |
| Update | `RunLengthEncoding::decode()`: delete the always-false `!is_string($text[0])` check | The only PHPStan error; 50% method coverage |
| Update | `RunLengthEncoding::encode()`: count with an int and append once per run | O(n²) today because of `substr_replace()` per byte |
| Delete | Unused `ErrorMessages::RLE_ODD_LENGTH`, `RLE_NON_NUMERIC_COUNT` (or use them if `decode()` gets validation) | Dead constants |
| Update | Inline messages → `ErrorMessages` constants: `HammingDistance`, `NaiveAlgorithmPatternSearch` (also fix "bigger **then**"), `RabinKarpAlgorithm` | Project rule |
| Update | One exception type for bad input: `InvalidArgumentException` (Naive and Rabin-Karp use `RuntimeException`) | Phase 4 rule |

### Other algorithms

| Action | What | Why |
|---|---|---|
| Add | `LevenshteinDistance`: test the uncovered method; add a plain `distance(string, string): int` next to `calculate()` (table + path) | 88.9% coverage; most callers only want the number |
| Update | `SlidingWindow::processFixedSizeSlidingWindow()`: add types (`callable` result, return type) and test `size <= 0` / `size > count` | |
| Update | Mark `AlgorythmesGlobalHelpers` `@internal` (`isOdd`, `isEven`, `swapValuesOfArray`, …) | Helpers, not library API |

### Missing for 1.0 (the only feature gap)

| Action | What | Why |
|---|---|---|
| Add | **One dynamic-programming algorithm** beyond Levenshtein: `LongestCommonSubsequence` (length + subsequence) or `Knapsack01` (value + chosen items), in `src/Algorithmes/DynamicProgramming/` | The last open M2 item in `PathToOnePointO.md` |

---

## Phase 4 — Cross-cutting API rules (decide once, apply everywhere) ⚠

| Rule | Today | Proposal |
|---|---|---|
| Size | `count()`, `size()`, `getSize()`, `getLength()`, `getNodesCount()` | Every collection implements `Countable`; keep at most one extra alias (or none) |
| To array | `toArray()`, `getAll()`, `getAllValues()` | `toArray()` everywhere |
| Iteration | Some structures implement `IteratorAggregate`, `Graph` only has the method | Every collection implements `IteratorAggregate`; document the order |
| Mutators | `$this` (lists, stack, queue, tree, graph nodes), `void` (heap, PQ, hash structures), `GraphEdge` (`addEdge`) | Pick per family and write it in the README |
| Bad input | `InvalidArgumentException`, `RuntimeException`, `OutOfBoundsException`, plain messages | `InvalidArgumentException` for bad arguments, `OutOfBoundsException` (or `INDEX_OUT_OF_BOUND`) for indexes, `RuntimeException` for invalid state; messages from `ErrorMessages` |
| Not found | `-1`, `false` (`Set::indexOf()`), `null`, exceptions | `-1` for index lookups, `null` for "no value", exceptions only for misuse |
| Value equality | `GeneralArrayAlgorithms::equals()` in lists/`Set`/`HashSet`, `===` elsewhere | `GeneralArrayAlgorithms::equals()` wherever values are compared |
| Internal nodes | Trees and `PriorityQueue` return nodes | No public method returns an internal node |
| Namespaces | `Zack\PhpDsAlgo\enums` (lowercase), `HashTabe`, `Algorythmes` | Keep the intentional misspellings (CLAUDE.md). Decide on `enums` → `Enums` now |

---

## Phase 5 — Documentation

| Action | What |
|---|---|
| Update | README: `Graph` is described as "Persistent/immutable"; it is mutable |
| Update | README "Known Quirks": remove every fixed quirk (the `foreach` gap note, the interpolation float index, and each one fixed in Phases 2–3) |
| Add | README sections + Table of Contents + Project Structure for `NaiveAlgorithmPatternSearch`, `RabinKarpAlgorithm`, `HammingDistance`, `RunLengthEncoding` |
| Add | A README "Versioning" section: semver policy (breaking = removing/renaming public methods, changing a contract or return/exception types; non-breaking = new structures, new optional parameters) |
| Add | `articles/` for `HashSet` and the string algorithms (every other structure has one) |
| Update | `TODO.md`, `PathToOnePointO.md`, `features.md` §5, `strings.md` (Rabin-Karp still marked planned): reconcile them with this file, or retire them in favor of it |
| Update | `CHANGELOG.md` `[Unreleased]` for every ⚠ change, with a migration note |

---

## Phase 6 — Release

1. All ⚠ items done or explicitly decided "keep as is" (written in the docs).
2. CI green on `main`: tests, PHPStan with an empty baseline, `composer validate`.
3. 100% method coverage on every shipped class (`AVLTree` excluded).
4. Tag `v0.6.0` (linked lists), then a `0.x` release per finished phase, so the breaking changes
   reach users before 1.0.
5. `CHANGELOG.md` + `changelogs/v1.0.0.md`, tag `v1.0.0`, check Packagist, add README badges
   (CI status, Packagist version).

---

## After 1.0 (`1.x`, nothing here is breaking)

- Structures: Trie, Disjoint Set / Union-Find, circular doubly linked list, linked-list-backed
  Stack/Queue, ring-buffer queue, skip list, segment tree, Fenwick tree, red-black tree, AVL tree
  (finished), `LinkedListBuilder`.
- Graph: Kruskal, Prim, Bellman-Ford, A*, undirected cycle detection, connected components.
- DP: the other of LCS/knapsack, coin change, LIS.
- Strings: longest palindromic substring, rolling-hash Rabin-Karp.
- Sorting: shell, counting, radix; comparator support.
- Sliding window: variable size, monotonic-deque min/max.
- Linked lists: the 50 planned methods (`stablize/DS/stabilizeLinkedList.md` §4).
