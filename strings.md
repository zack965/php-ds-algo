# String Algorithms

Reference documentation for the string algorithms in (or planned for) `php-ds-algo`.
Each entry gives its status, how the algorithm works, its complexity, when to use it,
the edge cases an implementation must handle, and a suggested public API.

Notation used throughout: `n` = text length, `m` = pattern length, `σ` = alphabet size,
`k` = number of matches/patterns, `z` = number of reported occurrences.

## Implementation map

Every algorithm not implemented yet (finished steps are ticked), easiest first. An algorithm always comes after the
ones it depends on, so the list can be followed from top to bottom.

| # | Algorithm | Details | Needs | Why it sits here |
|---|---|---|---|---|
| | **Level 1: easy** | | | |
| 1 | [ ] `ExpandAroundCenter` | §2.1 | — | Two pointers moving outward from each center |
| 2 | [ ] `JaroSimilarity` (🚧 started) | §3.2 | — | Matching window plus transposition count; finish the existing class |
| 3 | [ ] `JaroWinklerSimilarity` | §3.3 | 2 | Jaro plus a common-prefix bonus |
| | **Level 2: medium** | | | |
| 4 | [x] `SundayAlgorithm` (✅ first match only) | §1.7 | contract* | One shift table, and the simplest shift rule |
| 5 | [ ] `HorspoolAlgorithm` | §1.6 | contract* | Same idea as Sunday, with a slightly different table |
| 6 | [ ] `Trie` | §5.1 | — | Simple nodes, but a full data structure with its own interface |
| 7 | [ ] `ZAlgorithm` | §1.4 | contract* | Short code, but the Z-box reasoning takes care |
| 8 | [ ] `BurrowsWheelerTransform` | §4.2 | — | Start by sorting rotations; the inverse is the tricky half. Can be sped up after 12 |
| | **Level 3: hard** | | | |
| 9 | [ ] `ManachersAlgorithm` | §2.2 | 1 (to test against) | Mirror and boundary logic, similar to the Z-box |
| 10 | [ ] `BoyerMooreAlgorithm` | §1.5 | 5, contract* | Adds the good-suffix table, which is easy to get wrong |
| 11 | [ ] `AhoCorasickAlgorithm` | §1.8 | 6 | Trie plus failure links built with a BFS |
| 12 | [ ] `SuffixArray` (+ LCP) | §5.2 | — | Prefix doubling, then Kasai for the LCP array |
| | **Level 4: very hard** | | | |
| 13 | [ ] `SuffixAutomaton` | §5.4 | 12 (to test against) | Suffix links and state cloning |
| 14 | [ ] `SuffixTree` | §5.3 | 12 (to test against) | Ukkonen's algorithm; the largest and least needed |

\* **contract**: settle the shared return shape and empty-input behavior before step 4; see
"Inconsistency to resolve before adding more matchers" below.

**Improvement to existing code:** `RabinKarpAlgorithm` works, but it hashes every window from
scratch and returns only the first match. Add the rolling hash (§1.2) and return every match
once the contract is settled, around step 4.

**For each step:** write the class, add its tests, change its status in this file (map,
overview tree and section heading), then update `README.md` and `CHANGELOG.md`.

## Overview

```
Strings/
├── PatternMatching/
│   ├── NaiveAlgorithmPatternSearch   ✅ implemented
│   ├── RabinKarpAlgorithm            ✅ implemented (no rolling hash yet)
│   ├── KnuthMorrisPratt              ✅ implemented (as KMP)
│   ├── ZAlgorithm                    ⏳ planned
│   ├── BoyerMooreAlgorithm           ⏳ planned
│   ├── HorspoolAlgorithm             ⏳ planned
│   ├── SundayAlgorithm               ✅ implemented (first match only, no shift table yet)
│   └── AhoCorasickAlgorithm          ⏳ planned
├── Palindrome/
│   ├── ExpandAroundCenter            ⏳ planned
│   └── ManachersAlgorithm            ⏳ planned
├── Similarity/
│   ├── HammingDistance               ✅ implemented
│   ├── JaroSimilarity                🚧 unfinished
│   └── JaroWinklerSimilarity         ⏳ planned
├── Transformation/
│   ├── RunLengthEncoding             ✅ implemented
│   └── BurrowsWheelerTransform       ⏳ planned
└── Indexing/
    ├── Trie                          ⏳ planned
    ├── SuffixArray                   ⏳ planned
    ├── SuffixTree                    ⏳ planned
    └── SuffixAutomaton               ⏳ planned
```

| Algorithm | Category | Preprocessing | Query / run | Extra space |
|---|---|---|---|---|
| Naive | Pattern matching | — | O(n·m) | O(z) |
| Rabin-Karp | Pattern matching | O(m) | O(n + m) avg, O(n·m) worst | O(1) + O(z) |
| KMP | Pattern matching | O(m) | O(n) | O(m) |
| Z-Algorithm | Pattern matching | — | O(n + m) | O(n + m) |
| Boyer-Moore | Pattern matching | O(m + σ) | O(n/m) best, O(n·m) worst (O(n) with Galil rule) | O(m + σ) |
| Horspool | Pattern matching | O(m + σ) | O(n/m) best, O(n·m) worst | O(σ) |
| Sunday | Pattern matching | O(m + σ) | O(n/(m+1)) best, O(n·m) worst | O(σ) |
| Aho-Corasick | Multi-pattern matching | O(Σ|Pᵢ|·σ) | O(n + z) | O(Σ|Pᵢ|·σ) |
| Expand Around Center | Palindrome | — | O(n²) | O(1) |
| Manacher | Palindrome | — | O(n) | O(n) |
| Hamming | Similarity | — | O(n) | O(1) |
| Jaro | Similarity | — | O(|a|·|b|) | O(|a| + |b|) |
| Jaro-Winkler | Similarity | — | O(|a|·|b|) | O(|a| + |b|) |
| Run-Length Encoding | Transformation | — | decode O(n + m); encode O(n²) worst (see §4.1) | O(m) |
| Burrows-Wheeler | Transformation | — | O(n² log n) naive, O(n log n) via suffix array | O(n) |
| Trie | Indexing | O(Σ|wᵢ|) build | O(m) | O(Σ|wᵢ|·σ) |
| Suffix Array (+LCP) | Indexing | O(n log n) | O(m log n) | O(n) |
| Suffix Tree | Indexing | O(n) (Ukkonen) | O(m + z) | O(n·σ) |
| Suffix Automaton | Indexing | O(n) | O(m) | O(n·σ) |

---

## Conventions for this category

These apply to every class in this document so the algorithms stay interchangeable.

- **Namespace**: the two existing classes live in `Zack\PhpDsAlgo\Algorithmes\Strings\`
  (folder `src/Algorithmes/Strings/`). New classes should keep the `Strings` root and add
  the sub-folder, e.g. `Zack\PhpDsAlgo\Algorithmes\Strings\PatternMatching\RabinKarpAlgorithm`.
  Keep `Strings` rather than `String`: `string` is a PHP type name, and the existing
  namespace already uses the plural.
- **Static classes**: like `KMP` and the rest of `Algorithmes/`, pattern-matching,
  palindrome, similarity and transformation algorithms are static (`::run(...)`).
  The indexing structures (Trie, Suffix Array/Tree/Automaton) hold state and are built
  with `new`, like the other data structures.
- **Bytes vs. characters**: `KMP` (`str_split`) and `NaiveAlgorithmPatternSearch`
  (`strlen`/`$text[$i]`) both work on **bytes**, so a multibyte UTF-8 character counts
  as several positions and returned indexes are byte offsets. New algorithms should
  either follow the same rule and document it, or accept an `array<int, string>` of
  characters (e.g. from `mb_str_split()`) so callers can opt into character semantics.
- **Errors**: throw `InvalidArgumentException` with an `ErrorMessages` constant for
  invalid input (see `src/Constants/ErrorMessages.php`).
- **Tests**: `tests/Unit/Algorithmes/Strings/<SubFolder>/<Name>Test.php`. Every
  pattern-matching algorithm should be checked against the same shared data provider
  (and against `NaiveAlgorithmPatternSearch` on random inputs), since they must all
  return the same matches.

### Inconsistency to resolve before adding more matchers

`KMP` and `NaiveAlgorithmPatternSearch` disagree on both return shape and empty-input handling:

| | `KMP::run()` | `NaiveAlgorithmPatternSearch::run()` |
|---|---|---|
| Returns | `array<int, int>` — start indexes | `array<int, array{start_index: int, end_index: int}>` (end exclusive) |
| Empty text or pattern | returns `[]` | throws `RuntimeException` |
| Pattern longer than text | returns `[]` | throws `RuntimeException` |

Pick one contract (for example, start indexes plus `[]` for empty input, which is what
most callers expect) and make every new pattern-matching class follow it. An
`IPatternMatcher` interface with `public static function run(string $text, string $pattern): array`
would enforce it.

`RabinKarpAlgorithm::run()` and `SundayAlgorithm::run()` add a third shape: the first match as an
`int`, `-1` if there is none, and `0` for an empty pattern. For a pattern longer than the text,
Rabin-Karp throws `RuntimeException` while Sunday returns `-1`.

---

## 1. Pattern Matching

All matchers below find **every** occurrence of a pattern in a text, overlapping ones
included (`"aa"` in `"aaaa"` → `0, 1, 2`).

### 1.1 NaiveAlgorithmPatternSearch — ✅ implemented

`Zack\PhpDsAlgo\Algorithmes\Strings\NaiveAlgorithmPatternSearch` (`src/Algorithmes/Strings/NaiveAlgorithmPatternSearch.php`)

**Idea.** Slide a window of length `m` across the text one position at a time and
compare the window with the pattern.

**How the implementation works.** For each index `i`, it first checks the first
character (`$text[$i] == $pattern[0]`) as a cheap filter, and only then compares the
whole window with `substr($text, $i, $m) == $pattern`.

**Complexity.** O(n·m) time worst case (e.g. text `aaaa…a`, pattern `aa…ab`); O(z) extra space.

**API.**

```php
NaiveAlgorithmPatternSearch::run(string $text, string $pattern): array
// → [['start_index' => int, 'end_index' => int], ...]   (end_index exclusive)
```

```php
NaiveAlgorithmPatternSearch::run('abababa', 'aba');
// [['start_index' => 0, 'end_index' => 3],
//  ['start_index' => 2, 'end_index' => 5],
//  ['start_index' => 4, 'end_index' => 7]]
```

**Edge cases.** Throws `RuntimeException` if the text or pattern is empty, or if the
pattern is longer than the text. Case-sensitive. Byte-based.

**When to use.** Short patterns and short texts, or as the reference implementation that
the faster matchers are tested against.

---

### 1.2 RabinKarpAlgorithm — ✅ implemented (no rolling hash yet)

> The current `run(string $text, string $pattern): int` returns only the first match (or `-1`)
> and rehashes every window, so it is O(n·m). The rest of this section describes the target version.

**Idea.** Compare hashes instead of strings. Hash the pattern once, then compute the hash
of each text window in O(1) using a *rolling hash*, and only compare characters when the
hashes match.

**How it works.**

1. Choose a base `b` (e.g. 256 for bytes) and a large prime modulus `q`
   (e.g. 1 000 000 007).
2. `hash(s[0..m-1]) = (s[0]·b^(m-1) + s[1]·b^(m-2) + … + s[m-1]) mod q`.
3. Precompute `h = b^(m-1) mod q`.
4. Slide the window: `next = ((cur − s[i]·h)·b + s[i+m]) mod q`, keeping the result non-negative.
5. When `next == patternHash`, verify with a direct comparison so a hash collision
   (spurious hit) is never reported as a match.

**Complexity.** O(m) preprocessing; O(n + m) expected; O(n·m) worst case when almost
every window collides. O(1) extra space plus output.

**Strengths.** Extends naturally to searching for many patterns of the **same length**
at once (put all pattern hashes in a set), and to 2-D matching.

**Edge cases.** Use `intdiv`/`%` carefully: `(a − b) % q` can be negative in PHP, so add
`q` before taking the modulo. Keep intermediate products below `PHP_INT_MAX`
(with `q ≈ 10⁹` and `b = 256`, `q·b` stays well within 64-bit range).

**Suggested API.**

```php
RabinKarpAlgorithm::run(string $text, string $pattern, int $base = 256, int $modulus = 1_000_000_007): array
```

---

### 1.3 KnuthMorrisPratt (KMP) — ✅ implemented

`Zack\PhpDsAlgo\Algorithmes\Strings\KMP` (`src/Algorithmes/Strings/KMP.php`) — the class is
named `KMP`, not `KnuthMorrisPratt`. Renaming it would break existing callers; if the
longer name is wanted, add it as a `class_alias` or a subclass instead.

**Idea.** After a mismatch, never move backwards in the text. A precomputed table says how
much of the pattern is already known to match, so the search continues from there.

**LSP table** (Longest proper prefix which is also a Suffix, also called the *failure
function* or *prefix function*). `lsp[i]` = length of the longest proper prefix of
`pattern[0..i]` that is also a suffix of it.

```
pattern:  a  b  a  b  c  a  b  a  b  d
lsp:      0  0  1  2  0  1  2  3  4  0
```

**Search.** Walk the text with `i` and the pattern with `j`:

- characters match → advance both; if `j == m`, record a match at `i − m` and set `j = lsp[j − 1]` (so overlapping matches are found);
- mismatch with `j > 0` → `j = lsp[j − 1]` (don't move `i`);
- mismatch with `j == 0` → advance `i`.

**Complexity.** O(m) to build the table, O(n) to search, O(m) extra space.
Each step either advances `i` or decreases `j`, so the total is at most `2n` steps.

**API.**

```php
KMP::calculateLspTable(array $patternChars): array   // array<int, string> → array<int, int>
KMP::run(string $text, string $pattern): array       // → zero-based start indexes
```

```php
KMP::calculateLspTable(str_split('aabaaab')); // [0, 1, 0, 1, 2, 2, 3]
KMP::run('abababa', 'aba');                   // [0, 2, 4]
```

**Edge cases.** Empty text or empty pattern returns `[]`. Byte-based (`str_split`).
Uses loose `==` for character comparison; since both sides are one-character strings,
this behaves like `===` except for numeric strings such as `"0"`, so `===` is the safer
choice. See also `articles/17-kmp.md`.

---

### 1.4 ZAlgorithm — ⏳ planned

**Idea.** Build the *Z-array* of a string `s`: `Z[i]` = length of the longest substring
starting at `i` that is also a prefix of `s`. To search, run it on
`pattern + SEP + text`, where `SEP` is a character that occurs in neither; every
position with `Z[i] == m` is a match at `i − m − 1`.

**How it works.** Maintain the rightmost window `[L, R]` that matches a prefix of `s`.
For each `i`:

- if `i > R`, compare characters from scratch to compute `Z[i]` and set `[L, R]`;
- else set `Z[i] = min(R − i + 1, Z[i − L])`, and only extend by direct comparison if
  that reaches `R`.

```
s:  a  a  b  x  a  a  b
Z:  -  1  0  0  3  1  0
```

**Complexity.** O(n + m) time and space.

**Strengths.** Simpler to reason about than KMP. The Z-array is also useful on its own
(periodicity, counting distinct substrings, string compression).

**Edge cases.** The separator must not appear in either string. To avoid choosing one,
compute the Z-array over an `array` of characters and use a sentinel value that is not a
string (e.g. `null`).

**Suggested API.**

```php
ZAlgorithm::zArray(string $s): array            // array<int, int>, Z[0] = strlen($s) by convention
ZAlgorithm::run(string $text, string $pattern): array
```

---

### 1.5 BoyerMooreAlgorithm — ⏳ planned

**Idea.** Compare the pattern against the window **right to left**. On a mismatch,
two heuristics each propose a shift, and the larger one is taken. Long patterns often
skip most of the text without reading it.

**Bad-character rule.** If the text character `c` at the mismatch does not match, shift
the pattern so that the last occurrence of `c` in the pattern lines up with it, or past
it entirely if `c` does not occur in the pattern. Table: `last[c]` = last index of `c`
in the pattern, `−1` if absent. Shift = `max(1, j − last[c])`.

**Good-suffix rule.** If the suffix `t` of the pattern already matched, shift so that the
next occurrence of `t` in the pattern (preceded by a different character) lines up with
it, or, failing that, the longest prefix of the pattern that matches a suffix of `t`.
Precomputed in O(m) using a border-position table.

**Complexity.** Preprocessing O(m + σ). Best case O(n/m). Worst case O(n·m) for the basic
version; O(n + m) with the Galil rule (don't re-compare the known-matching prefix after a
full match).

**When to use.** Long patterns over large alphabets (natural-language text) — the
classic choice for "find" in text editors.

**Suggested API.**

```php
BoyerMooreAlgorithm::badCharacterTable(string $pattern): array   // array<string, int>
BoyerMooreAlgorithm::goodSuffixTable(string $pattern): array      // array<int, int>
BoyerMooreAlgorithm::run(string $text, string $pattern): array
```

---

### 1.6 HorspoolAlgorithm (Boyer-Moore-Horspool) — ⏳ planned

**Idea.** A simplified Boyer-Moore that keeps only a bad-character table, but always
uses the text character aligned with the **last** position of the window, regardless of
where the mismatch happened.

**Shift table.** For each character `c`, `shift[c]` = distance from the last occurrence of
`c` in `pattern[0..m−2]` (excluding the last character) to the end of the pattern; `m`
if `c` does not occur there.

```
pattern: "abcab"  (m = 5)
shift:   a → 1, b → 3, c → 2, anything else → 5
```

**Search.** Compare the window with the pattern (in any order, usually right to left);
then, match or not, advance by `shift[text[i + m − 1]]`.

**Complexity.** O(m + σ) preprocessing; O(n/m) best and typical average on large
alphabets; O(n·m) worst case.

**When to use.** Most of Boyer-Moore's practical speed with a fraction of the code.

**Suggested API.**

```php
HorspoolAlgorithm::shiftTable(string $pattern): array
HorspoolAlgorithm::run(string $text, string $pattern): array
```

---

### 1.7 SundayAlgorithm (Quick Search) — ✅ implemented (first match only, no shift table yet)

`Zack\PhpDsAlgo\Algorithmes\Strings\SundayAlgorithm` (`src/Algorithmes/Strings/SundayAlgorithm.php`)

> The current `run(string $string, string $pattern): int` returns only the first match (or `-1`;
> `0` for an empty pattern) and rescans the pattern for each shift instead of using a
> precomputed table. Each window therefore costs O(m): about O(n) when most shifts are
> `m + 1`, O(n·m) worst case. The rest of this section describes the target version.

**Idea.** Like Horspool, but on a mismatch look at the character **just after** the
window (`text[i + m]`), since it will be inside the window after any shift.

**Shift table.** `shift[c]` = `m − lastIndex(c)` where `lastIndex` is the last
occurrence of `c` anywhere in the pattern; `m + 1` if `c` does not occur.

**Search.** Compare the window with the pattern; then advance by `shift[text[i + m]]`.
When `i + m == n` there is no next character and the search ends.

**Complexity.** O(m + σ) preprocessing; best case O(n/(m+1)); worst case O(n·m).
Shifts can be one larger than Horspool's, which helps on short patterns.

**Edge cases.** Guard the read of `text[i + m]` at the end of the text.

**Suggested API.**

```php
SundayAlgorithm::shiftTable(string $pattern): array
SundayAlgorithm::run(string $text, string $pattern): array
```

---

### 1.8 AhoCorasickAlgorithm — ⏳ planned

**Idea.** Search for **many patterns at once** in a single pass over the text. Build a
trie of all patterns, then add *failure links* (KMP's LSP table generalised to a trie)
so the automaton never backtracks over the text.

**Construction.**

1. Insert every pattern into a trie; mark the node where each pattern ends with that pattern's id.
2. BFS from the root to compute, for each node, `fail` = the node for the longest proper
   suffix of its string that is also a path in the trie (root's children fail to root).
3. Compute *output links*: each node also reports the patterns of the nodes reachable
   via its failure chain (`output[v] ∪= output[fail[v]]`, or keep a separate
   dictionary-suffix link to avoid copying).

**Search.** From the current node, follow the text character's edge; if there is none,
follow `fail` until one exists or you reach the root. Report every pattern in the
current node's output.

**Complexity.** Build: O(Σ|Pᵢ|·σ) with full transition tables, or O(Σ|Pᵢ|) with
failure-following. Search: O(n + z).

**When to use.** Keyword filtering, virus/IDS signatures, dictionary matching (grep -F
with many patterns).

**Edge cases.** Duplicate patterns, a pattern that is a substring of another
(`"he"` and `"she"`), empty pattern list, empty pattern string.

**Suggested API.** Stateful (build once, search many texts):

```php
$ac = new AhoCorasickAlgorithm(['he', 'she', 'his', 'hers']);
$ac->search('ushers');
// [['pattern' => 'she', 'start_index' => 1],
//  ['pattern' => 'he',  'start_index' => 2],
//  ['pattern' => 'hers','start_index' => 2]]
```

---

## 2. Palindromes

Both algorithms find the **longest palindromic substring**; both can also count all
palindromic substrings.

### 2.1 ExpandAroundCenter — ⏳ planned

**Idea.** Every palindrome mirrors around a center. There are `2n − 1` centers: each
character (odd length) and each gap between two characters (even length). From each
center, expand outward while both ends match.

```
for c in 0 .. n−1:
    expand(c, c)       # odd
    expand(c, c + 1)   # even
expand(l, r): while l ≥ 0 and r < n and s[l] == s[r]: l--, r++
              palindrome is s[l+1 .. r−1]
```

**Complexity.** O(n²) time worst case (e.g. `aaaa…a`), O(1) extra space.

**When to use.** Short strings, or when simplicity matters more than speed.

**Suggested API.**

```php
ExpandAroundCenter::longestPalindrome(string $s): string
ExpandAroundCenter::countPalindromes(string $s): int
ExpandAroundCenter::isPalindrome(string $s): bool
```

---

### 2.2 ManachersAlgorithm — ⏳ planned

**Idea.** Expand-around-center in linear time, by reusing the mirror image of
palindromes already found.

**How it works.**

1. Transform `s` to remove the odd/even distinction: `"abba"` → `"^#a#b#b#a#$"`
   (sentinels `^`/`$` stop expansion without bounds checks; use values that cannot
   occur in `s`, or work on an array with non-string sentinels).
2. `P[i]` = radius of the longest palindrome centered at `i` in the transformed string.
3. Track the palindrome reaching furthest right: center `C`, right edge `R`.
   For each `i`:
   - mirror = `2C − i`; if `i < R`, start with `P[i] = min(R − i, P[mirror])`;
   - expand while `t[i + P[i] + 1] == t[i − P[i] − 1]`;
   - if `i + P[i] > R`, set `C = i`, `R = i + P[i]`.
4. The maximum `P[i]` is the length of the longest palindrome in the original string;
   it starts at `(i − P[i]) / 2`.

**Complexity.** O(n) time — `R` only ever moves right. O(n) space.

**Suggested API.**

```php
ManachersAlgorithm::radii(string $s): array          // P array, for advanced use
ManachersAlgorithm::longestPalindrome(string $s): string
ManachersAlgorithm::countPalindromes(string $s): int // Σ ceil(P[i] / 2) over the transformed string
```

**Testing.** Compare against `ExpandAroundCenter` on random strings over a small
alphabet (`'ab'`), which produces many palindromes.

---

## 3. Similarity

Unlike `LevenshteinDistance` (already in the library, `src/Algorithmes/LevenshteinDistance.php`),
these measures don't count insertions or deletions.

### 3.1 HammingDistance — ✅ implemented

`Zack\PhpDsAlgo\Algorithmes\Strings\HammingDistance` (`src/Algorithmes/Strings/HammingDistance.php`).
It lives directly in `Strings/`, like `KMP` and `NaiveAlgorithmPatternSearch`, not in a
`Similarity/` sub-folder.

**Definition.** For two strings of **equal length**, the number of positions where they
differ. Only substitutions count, which is why the lengths must match.

```
karolin
kathrin   →  distance 3  (r/t, o/h, l/r)
```

**How the implementation works.** It checks that both strings have the same `strlen()`,
then walks both with one index and counts the positions where `$textOne[$i] !== $textTwo[$i]`.

**Complexity.** O(n) time, O(1) space.

**API.**

```php
HammingDistance::run(string $textOne, string $textTwo): int
```

```php
HammingDistance::run('karolin', 'kathrin'); // 3
HammingDistance::run('1011101', '1001001'); // 2
HammingDistance::run('', '');               // 0
HammingDistance::run('abc', 'abcd');        // throws InvalidArgumentException
```

**Behavior and edge cases.**

- Unequal lengths → `InvalidArgumentException` (`"Both strings must have the same length."`).
  Hamming distance is undefined there; use `LevenshteinDistance` instead.
- Two empty strings → `0`.
- Case-sensitive: `run('Hello', 'hello')` is `1`.
- The result is symmetric: `run(a, b) === run(b, a)`.
- **Byte-based**, like the rest of `Strings/`: lengths are byte lengths and each byte is
  compared on its own. So `run('café', 'cafe')` throws (5 bytes vs. 4), and
  `run('é', 'è')` is `1`, not because one character differs but because only the second
  of their two UTF-8 bytes differs (`C3 A9` vs. `C3 A8`).

**Tests.** `tests/Unit/Algorithmes/Strings/HammingDistanceTest.php`.

#### Bitwise distance — `bitDistance()`

The same idea applied to the bits of two integers: the number of bit positions where
they differ. Used in error-correcting codes and for comparing hashes and bit masks.

```php
HammingDistance::bitDistance(int $a, int $b): int
```

```php
HammingDistance::bitDistance(5, 6);   // 2   (101 vs 110)
HammingDistance::bitDistance(1, 4);   // 2   (001 vs 100)
HammingDistance::bitDistance(0, 255); // 8
HammingDistance::bitDistance(-1, 0);  // 64  (on 64-bit PHP)
```

**How it works.** Converts both integers with `decbin()`, left-pads the shorter result
with zeros to the same length, and passes both strings to `run()`. The padding is
required: `decbin()` drops leading zeros, so `1` (`"1"`) and `2` (`"10"`) would
otherwise have different lengths and `run()` would throw.

**Behavior.**

- Equal integers → `0`. Never throws.
- Symmetric: `bitDistance(a, b) === bitDistance(b, a)`.
- Always equal to the number of set bits in `$a ^ $b`.
- Negative integers are compared in two's complement, as `decbin()` returns them: always
  `PHP_INT_SIZE * 8` bits (64 on 64-bit PHP). So a negative number paired with a small
  positive one usually gives a large distance: `bitDistance(-1, 5)` is `62`.

**Complexity.** O(w) time and space, where `w` is the binary length of the larger
integer (at most `PHP_INT_SIZE * 8`).

**Tests.** Covered in `tests/Unit/Algorithmes/Strings/HammingDistanceTest.php`, including
a check against the set-bit count of `$a ^ $b` on 300 random pairs.

**Possible addition.** A character-level variant of `run()` using `mb_str_split()` for
UTF-8 input.

---

### 3.2 JaroSimilarity — 🚧 unfinished

**Definition.** A score in `[0, 1]` (1 = identical) designed for short strings such as
names. It counts matching characters that are "close enough" and penalises transpositions.

1. **Match window**: `w = max(0, floor(max(|a|, |b|) / 2) − 1)`.
2. **Matches** `m`: a character `a[i]` matches `b[j]` if they are equal, `|i − j| ≤ w`,
   and `b[j]` has not already been matched.
3. **Transpositions** `t`: take the matched characters of `a` and of `b` in order;
   `t` = (number of positions where they differ) / 2.
4. `jaro = 0` if `m = 0`, otherwise

```
jaro = ( m/|a| + m/|b| + (m − t)/m ) / 3
```

**Example.** `MARTHA` vs `MARHTA`: `m = 6`, `t = 1` (T/H swapped) →
`(6/6 + 6/6 + 5/6) / 3 ≈ 0.944`.

**Complexity.** O(|a|·|b|) worst case (O(|a|·w) with the window), O(|a| + |b|) space.

**Edge cases.** Both empty → `1.0`; one empty → `0.0`.

**Suggested API.**

```php
JaroSimilarity::similarity(string $a, string $b): float
```

---

### 3.3 JaroWinklerSimilarity — ⏳ planned

**Definition.** Jaro similarity boosted for strings that share a common prefix, since
typos are less frequent at the start of names.

```
jw = jaro + ℓ · p · (1 − jaro)
```

- `ℓ` = length of the common prefix, capped at 4;
- `p` = scaling factor, standard `0.1`; must not exceed `0.25`, or the score can exceed 1.
- Some implementations only apply the boost when `jaro` is above a threshold
  (commonly `0.7`); make this an optional parameter.

**Example.** `MARTHA` vs `MARHTA`: `jaro ≈ 0.944`, `ℓ = 3` →
`0.944 + 3 · 0.1 · 0.056 ≈ 0.961`.

**Complexity.** Same as Jaro.

**Suggested API.** Reuse `JaroSimilarity` internally.

```php
JaroWinklerSimilarity::similarity(
    string $a,
    string $b,
    float $prefixScale = 0.1,
    ?float $boostThreshold = null,
): float   // throws InvalidArgumentException if $prefixScale > 0.25 or < 0
```

---

## 4. Transformation

### 4.1 RunLengthEncoding — ✅ implemented

`Zack\PhpDsAlgo\Algorithmes\Strings\RunLengthEncoding` (`src/Algorithmes/Strings/RunLengthEncoding.php`).
It lives directly in `Strings/`, like `KMP` and `HammingDistance`, not in a
`Transformation/` sub-folder.

**Idea.** Replace each run of repeated bytes with the byte and its count.

**Format.** Each run is written as `<byte><count>`, and runs are joined by `|`:

```
"aaaaaaaaaabbbbbbbbbbbbbbbbbbbbcchhhhhh"  →  "a10|b20|c2|h6"
"aaabccdddd"                              →  "a3|b1|c2|d4"
```

- The run character is always **exactly one byte**, and it is always followed by its
  count. That removes the usual digit ambiguity: digits, `|` and whitespace can all be
  run characters. `"111"` encodes to `"13"` (the byte `1`, three times), and `"a||b"`
  to `"a1||2|b1"`.
- Every run gets a count, including runs of one (`b1`).
- Counts are plain decimal, at least 1, with no leading zeros. Two neighbouring runs
  never have the same byte.

**How the implementation works.**

- `encode()` starts with `<first byte>1`, then walks the rest of the string. A repeated
  byte increments the count and overwrites the old count at the end of the output with
  `substr_replace()`. A new byte appends `|<byte>1`.
- `decode()` walks the encoded string: it takes one byte as the run character, reads the
  digits after it as the count, appends `str_repeat()` of the byte, then skips one byte
  (the `|`) and repeats.

**Complexity.**

- `decode()`: O(n + m) for `n` input bytes and `m` output bytes.
- `encode()`: O(n · k) for `k` output bytes, O(n²) in the worst case. `substr_replace()`
  copies the output built so far on every repeated byte. Building the count with a
  counter and appending it once per run would make it O(n).

**API.**

```php
RunLengthEncoding::encode(string $text, bool $escapeSpecialCharacters = false): string
RunLengthEncoding::decode(string $text): string
```

```php
RunLengthEncoding::encode('aaabbc');      // 'a3|b2|c1'
RunLengthEncoding::encode('111');         // '13'
RunLengthEncoding::encode('a||b');        // 'a1||2|b1'
RunLengthEncoding::encode('  ab  ');      // ' 2|a1|b1| 2'   (whitespace is kept)
RunLengthEncoding::encode('');            // ''

RunLengthEncoding::decode('a3|b2|c1');    // 'aaabbc'
RunLengthEncoding::decode('13');          // '111'
RunLengthEncoding::decode('|2');          // '||'
RunLengthEncoding::decode('');            // ''
```

**Escape mode.** With `$escapeSpecialCharacters = true`, `encode()` escapes the text
**before** run-length encoding it: `\` becomes `\\`, and the bytes `\n` `\r` `\t` `\0`
`\v` `\f` become the two-character sequences `\n` `\r` `\t` `\0` `\v` `\f`. The output
then contains none of those raw bytes, which is useful when it has to fit on one line.

```php
RunLengthEncoding::encode("line\n", true);   // 'l1|i1|n1|e1|\1|n1'
RunLengthEncoding::encode('a\\b', true);     // 'a1|\2|b1'
RunLengthEncoding::encode("\n\n\n", true);   // '\1|n1|\1|n1|\1|n1'
```

- Because escaping happens first, a run of special bytes is no longer one run:
  `"\n\n\n"` becomes 6 runs instead of `"\n3"`.
- `decode()` has no matching flag and does not undo the escaping:
  `decode(encode($s, true))` returns the escaped text, so
  `decode('a1|\1|n1')` is `'a\n'` (a backslash and `n`), not `"a"` plus a newline.

**Behavior and edge cases.**

- Empty string ↔ empty encoding.
- **Round trip:** `decode(encode($s)) === $s` for every string `$s` in the default mode,
  and `encode(decode($x)) === $x` for every output `$x` of `encode()`.
- Whitespace and control bytes are data: neither method trims its input, and in the
  default mode they appear raw in the output (`"line\n"` → `"l1|i1|n1|e1|\n1"`).
- **Byte-based**, like the rest of `Strings/`: a multibyte UTF-8 character is encoded as
  one run per byte (`'é'` → `"\xC31|\xA91"`) and still round-trips.
- **`decode()` only supports output of `encode()`.** Other strings are not validated
  and give a wrong result instead of an error: `decode('a')` is `''`,
  `decode('a3|b')` is `'aaa'`, `decode('a3,b2')` is `'aaabb'`, `decode('a1.5')` is `'a'`.
- `decode()` contains one `InvalidArgumentException` (`ErrorMessages::RLE_INVALID_CHARACTERS`),
  guarded by `!is_string($text[0])`. A byte of a string is always a string, so it never
  triggers (PHPStan flags it as always false).
- A very large count needs that much memory: `decode('a999999999')` asks for about
  1 GB and ends in a fatal "memory exhausted" error rather than an exception.
- RLE only shrinks data with long runs. On text without runs the output grows to almost
  three times the input (`"abc"` → `"a1|b1|c1"`, 3 bytes → 8). It pairs well with the
  Burrows-Wheeler Transform, which creates runs.

**Tests.**

- `tests/Unit/Algorithmes/Strings/RunLengthEncodingEncodeTest.php`: both modes, counts
  across digit-length boundaries, digits / `|` / whitespace / control bytes / backslashes
  / multibyte characters as data, and a check that no PHP warning is raised.
- `tests/Unit/Algorithmes/Strings/RunLengthEncodingDecodeTest.php`: only real `encode()`
  outputs (a guard test enforces this). Every expected output of the encode test in both
  modes, every byte 0x00–0xFF as a run character, round trips (including pseudo-random
  strings), escape-mode output, and `encode(decode($x)) === $x`. Malformed input is out
  of scope. Any debug output from `decode()` is ignored.

**Possible additions.**

- Validate input in `decode()` (missing count, separator other than `|`, trailing bytes)
  and throw `InvalidArgumentException`, for example with `ErrorMessages::RLE_NON_NUMERIC_COUNT`.
- An `$unescapeSpecialCharacters` flag on `decode()` to reverse escape mode.
- A structured form: `encodeToPairs(string $s): array` returning
  `array<int, array{0: string, 1: int}>` and `decodeFromPairs(array $pairs): string`.

---

### 4.2 BurrowsWheelerTransform — ⏳ planned

**Idea.** A reversible permutation of a string that groups equal characters together,
making it far more compressible by RLE / move-to-front. Used by `bzip2` and in genome
aligners (as the basis of the FM-index).

**Forward transform.**

1. Append a sentinel `$` that does not occur in the input and sorts before every other
   character.
2. List all rotations of the string and sort them.
3. The output is the **last column** of the sorted rotations.

```
input: "banana$"
sorted rotations:          last column
$banana                    a
a$banan                    n
ana$ban                    n
anana$b                    b
banana$                    $
na$bana                    a
nana$ba                    a
output: "annb$aa"
```

**Inverse transform (LF-mapping).** The first column `F` is the sorted last column `L`.
The *k-th* occurrence of a character in `L` is the same text character as its *k-th*
occurrence in `F`. Starting from the row with `$`, repeatedly map `L → F` to rebuild
the string backwards in O(n).

**Complexity.** Forward: O(n² log n) with naive rotation sorting; O(n log n) (or O(n))
by reading the last column off a suffix array: `BWT[i] = s[SA[i] − 1]`
(or `$` when `SA[i] = 0`). Inverse: O(n) time and space.

**Edge cases.** Input that already contains the sentinel → throw, or let the caller
choose the sentinel. Empty string.

**Suggested API.**

```php
BurrowsWheelerTransform::transform(string $s, string $sentinel = '$'): string
BurrowsWheelerTransform::inverse(string $bwt, string $sentinel = '$'): string
```

---

## 5. Indexing

These are data structures built once over a text or a word set and then queried many
times. Unlike the rest of this document they are **stateful** (`new …`) and mutable or
read-only rather than static.

### 5.1 Trie (Prefix Tree) — ⏳ planned

**Idea.** A tree where each edge is a character and each root-to-node path spells a
prefix. Nodes mark whether a word ends there (and optionally how many words pass through,
for prefix counting).

**Operations.**

- `insert(word)` — walk/create one node per character, mark the end. O(L).
- `search(word)` — walk; true only if the final node is marked as a word end. O(L).
- `startsWith(prefix)` — walk; true if the path exists. O(L).
- `delete(word)` — unmark the end, then prune nodes that no longer lead to any word. O(L).
- `wordsWithPrefix(prefix)` — walk to the prefix node, then DFS to collect words
  (autocomplete). O(L + output size).

**Complexity.** O(L) per operation for a word of length L. Space O(total characters)
nodes; each node's children are best stored as a PHP `array<string, TrieNode>`, so
unused alphabet slots cost nothing.

**Edge cases.** Empty string as a word (mark the root), duplicate inserts (keep a count
or ignore), deleting a word that is a prefix of another (`"car"` vs `"cart"`), case
sensitivity, multibyte input (use `mb_str_split`).

**Suggested API.**

```php
interface ITrie extends \Countable, \IteratorAggregate {
    public function insert(string $word): void;
    public function search(string $word): bool;
    public function startsWith(string $prefix): bool;
    public function delete(string $word): bool;
    public function wordsWithPrefix(string $prefix): array;
    public function countWordsWithPrefix(string $prefix): int;
}
```

Aho-Corasick (§1.8) is built on top of a trie; share the node class if possible.

---

### 5.2 SuffixArray — ⏳ planned

**Idea.** The array of starting indexes of all suffixes of a string, sorted
lexicographically. A memory-friendly alternative to a suffix tree.

```
s = "banana"
i  suffix        sorted:  SA  suffix
0  banana                 5   a
1  anana                  3   ana
2  nana                   1   anana
3  ana                    0   banana
4  na                     4   na
5  a                      2   nana
SA = [5, 3, 1, 0, 4, 2]
```

**Construction.**

- Naive: sort indexes by comparing suffixes — O(n² log n).
- **Prefix doubling** (recommended here): rank suffixes by their first 1, 2, 4, …
  characters; each round sorts by the pair `(rank[i], rank[i + k])`. O(n log² n) with
  `usort`, O(n log n) with radix sort.
- SA-IS / DC3: O(n), considerably more code.

**LCP array (Kasai's algorithm).** `LCP[i]` = longest common prefix of the suffixes at
`SA[i − 1]` and `SA[i]`. Computed in O(n) using the inverse suffix array and the fact
that the LCP drops by at most 1 when moving from suffix `i` to `i + 1`.
For `"banana"`: `LCP = [0, 1, 3, 0, 0, 2]`.

**Queries.**

- Pattern search: two binary searches for the range of suffixes starting with the
  pattern — O(m log n); all matches are `SA[lo..hi]`.
- Number of distinct substrings: `n(n+1)/2 − Σ LCP`.
- Longest repeated substring: max `LCP` value.
- Longest common substring of two strings: build over `a + SEP + b`.

**Suggested API.**

```php
$sa = new SuffixArray('banana');
$sa->getSuffixArray();        // [5, 3, 1, 0, 4, 2]
$sa->getLcpArray();           // [0, 1, 3, 0, 0, 2]
$sa->search('ana');           // [1, 3]  (sorted start indexes)
$sa->countDistinctSubstrings(); // 15
$sa->longestRepeatedSubstring(); // "ana"
```

---

### 5.3 SuffixTree — ⏳ planned

**Idea.** A compressed trie of all suffixes of `s + $`. Every internal node has at least
two children, so the tree has at most `2n` nodes; edges are stored as `[start, end]`
index ranges into the text rather than as copied substrings.

**Construction.**

- Naive: insert every suffix into a compressed trie — O(n²).
- **Ukkonen's algorithm**: online, O(n). Adds one character per phase, using an
  *active point* (node, edge, length), a *remainder* count, *suffix links* between
  internal nodes, and a shared global `end` for leaf edges so extending all leaves is
  O(1). Correct but intricate; budget extra test time.

**Queries.** Pattern search O(m) (+ O(z) to list matches by collecting the leaves below
the match); longest repeated substring = deepest internal node; longest common substring
of several strings via a generalised suffix tree.

**Complexity.** O(n) build (Ukkonen), O(n·σ) memory — high in PHP, since every node is
an object with a children array.

**Recommendation.** For this library, implement `SuffixArray` + LCP first: it answers
most of the same queries in O(n) memory with far less code. Treat `SuffixTree` as an
advanced, optional addition.

**Suggested API.**

```php
$st = new SuffixTree('banana');
$st->contains('nan');          // true
$st->search('ana');            // [1, 3]
$st->longestRepeatedSubstring(); // "ana"
```

---

### 5.4 SuffixAutomaton — ⏳ planned

**Idea.** The smallest deterministic automaton that accepts exactly the substrings of
`s`. Each state stands for a set of substrings that end at the same set of positions
(the same *endpos* set).

**Per-state data.** `len` (length of the longest substring in the state), `link`
(suffix link to the state of the longest suffix in a different endpos class), and
`next` (transitions, `array<string, int>`).

**Construction (online, one character at a time).**

1. Create a new state `cur` with `len = len[last] + 1`.
2. Walk suffix links from `last`, adding transition `c → cur` until a state already has
   a `c` transition (state `p`, target `q`) or you pass the root.
3. If none: `link[cur] = root`. If `len[p] + 1 == len[q]`: `link[cur] = q`.
   Otherwise **clone** `q` (copy its transitions and link, `len = len[p] + 1`),
   redirect the `c`-transitions that pointed to `q` to the clone, and set both
   `link[q]` and `link[cur]` to the clone.
4. `last = cur`.

**Size.** At most `2n − 1` states and `3n − 4` transitions (for `n ≥ 3`). O(n) build
for a constant-size alphabet (O(n log σ) with sorted maps).

**Queries.**

- Is `t` a substring? Follow transitions — O(|t|).
- Number of distinct substrings: `Σ (len[v] − len[link[v]])` over all non-root states.
- Number of occurrences of `t`: precompute endpos sizes by propagating counts along
  suffix links in decreasing `len` order.
- Longest common substring of `s` and `t`: run `t` through the automaton of `s`,
  following suffix links on mismatch — O(|t|).

**Suggested API.**

```php
$sam = new SuffixAutomaton('banana');
$sam->contains('nan');                 // true
$sam->countDistinctSubstrings();       // 15
$sam->countOccurrences('ana');         // 2
$sam->longestCommonSubstring('ananas'); // "anana"
```

**Testing.** Cross-check `countDistinctSubstrings()` and `contains()` against
`SuffixArray` and a brute-force set of all substrings on random short strings.

---

## Suggested implementation order

See the [Implementation map](#implementation-map) at the top of this file.
