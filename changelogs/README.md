# Changelog

One file per released version, generated from git tags and history. Format
loosely follows [Keep a Changelog](https://keepachangelog.com/) — grouped
into Added / Changed / Fixed / Removed where the commit history makes that
distinction clear.

The root [`/CHANGELOG.md`](../CHANGELOG.md) mirrors these same entries as a
single aggregate file (Keep a Changelog style, all versions in one place) —
keep both in sync when cutting a new release: add the detailed per-version
file here, then append the same entry to the root file.

| Version | Date | Summary |
|---|---|---|
| [v0.6.0](v0.6.0.md) | 2026-12-13 | Linked lists reworked (mutable, value-based API, fail-fast iteration, `equals()`/`isEmpty()`/`clone`), `TopologicalSort`, string algorithms (naive search, Rabin-Karp, Hamming distance, run-length encoding), graph algorithms moved to `Algorithmes\Graph`, PHPStan. |
| [v0.5.0](v0.5.0.md) | 2026-09-12 | `CircularLinkedList`, `Deque`, `BinaryTree`/`BinarySearchTree`, heap/bucket sort, KMP substring search — plus three tree logic bugs and a Queue capacity redesign. |
| [v0.4.0](v0.4.0.md) | 2026-08-22 | `HashTable`, `HashMap`, `Set`, `HashSet` — the first hash-based and set-based data structures. |
| [v0.3.0](v0.3.0.md) | 2026-08-20 | `MinHeap`/`MaxHeap`, `PriorityQueue`, `DijkstraAlgorithm` shortest path, `PathToOnePointO.md`, root `CHANGELOG.md`. |
| [v0.2.0](v0.2.0.md) | 2026-08-05 | Linear/ternary/Fibonacci search, directed-graph cycle detection, adjacency matrix support. |
| [v0.1.1](v0.1.1.md) | 2026-08-04 | Merge sort, quick sort, Levenshtein distance, `CONTRIBUTING.md`. |
| [v0.1.0](v0.1.0.md) | 2026-07-21 | Initial release — linked lists, stack, queue, graph, BFS/DFS, bubble/selection/insertion sort, search algorithms, sliding window. |

Unreleased: nothing past `v0.6.0` as of 2026-12-13.

Regenerate/extend this by walking tags in creation order and diffing each
against the previous one:

```bash
git tag --sort=creatordate
git log --reverse --format='%h %ad %s' --date=short <prev-tag>..<tag>
git diff --stat <prev-tag> <tag>
```
