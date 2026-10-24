<?php


namespace Zack\PhpDsAlgo\Algorithmes\Strings;

use RuntimeException;

/**
 * Brute-force (naive) substring search.
 *
 * Slides the pattern over the text one position at a time and compares the
 * window with the pattern. Overlapping matches are all reported.
 * Time complexity: O(n * m), space complexity: O(k) for k matches.
 */
class NaiveAlgorithmPatternSearch
{
    /**
     * Finds every occurrence of $pattern in $text (case sensitive).
     *
     * @param string $text    The text to search in.
     * @param string $pattern The pattern to look for.
     *
     * @return array<int, array{start_index: int, end_index: int}> One entry per match;
     *         start_index is inclusive and end_index is exclusive. Empty when there is no match.
     *
     * @throws RuntimeException If the text or the pattern is empty, or if the pattern is longer than the text.
     */
    public static function run(string $text, string $pattern): array
    {
        $results = [];
        $textLength = strlen($text);
        $patternLength = strlen($pattern);
        if ($patternLength == 0 || $textLength == 0) {
            throw new RuntimeException("Text and pattern must not be empty.");
        }
        if ($patternLength > $textLength) {
            throw new RuntimeException("Pattern bigger then the text");
        }
        $i = 0;
        while ($i < $textLength) {
            if ($text[$i] == $pattern[0]) {
                $substring = substr($text, $i, $patternLength);
                if ($substring == $pattern) {
                    $results[] = [
                        "start_index" => $i,
                        "end_index" => $i + $patternLength
                    ];
                }
            }
            $i = $i + 1;
        }
        return $results;
    }
}
