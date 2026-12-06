<?php

namespace Zack\PhpDsAlgo\Algorithmes\Strings;


use Zack\PhpDsAlgo\Helpers\Algorythmes\AsciString;
use RuntimeException;

/**
 * Rabin-Karp substring search.
 *
 * Compares the hash of the pattern with the hash of each text window of the
 * same length, and only compares the strings themselves when the hashes are
 * equal, so a hash collision is never reported as a match.
 *
 * Note: every window is hashed from scratch (no rolling hash), so the running
 * time is O(n * m) in every case, where n is the text length and m the
 * pattern length. Extra space is O(m) for the current window.
 */
class RabinKarpAlgorithm
{
    /**
     * Finds the first occurrence of $pattern in $text (case sensitive).
     *
     * Works on bytes: the returned index is a byte offset, so it can differ
     * from the character position when the text contains multibyte UTF-8.
     * Only the first match is returned; overlapping or later occurrences are
     * not reported.
     *
     * @param string $text    The text to search in.
     * @param string $pattern The pattern to look for.
     *
     * @return int Zero-based byte index of the first occurrence, -1 if the
     *             pattern does not occur in the text, or 0 if the pattern is
     *             an empty string (checked before any other validation).
     *
     * @throws RuntimeException If the pattern is longer than the text.
     */
    public static function run(string $text, string $pattern): int
    {
        if ($pattern === '') {
            return 0;
        }
        $base = 256;
        $prime = 101;
        $hash_patter = self::HashString($pattern, $base, $prime);
        $window = strlen($pattern);
        $textLength = strlen($text);
        if ($textLength < $window) {
            throw new RuntimeException(
                "Pattern length ($window) must be smaller or equal than string length ($textLength)."
            );
        }
        $index = 0;
        $stepsCount = $textLength - $window;
        while ($index <= $stepsCount) {
            $subStr = substr($text, $index, $window);
            $hash_sub_str = self::HashString($subStr, $base, $prime);
            if ($hash_patter === $hash_sub_str && $subStr === $pattern) {
                return $index;
            }
            $index += 1;
        }
        return -1;
    }

    /**
     * Computes the polynomial hash of a string modulo a prime.
     *
     * hash = (c0 * base^(k-1) + c1 * base^(k-2) + ... + c(k-1)) mod prime,
     * where ci is the code that AsciString::getAsciiCode() returns for the
     * i-th byte. That helper only knows the lowercase letters a-z; any other
     * byte (uppercase, digits, spaces, punctuation, multibyte UTF-8 bytes)
     * returns null and therefore contributes 0. This only makes collisions
     * more frequent; run() still verifies every hash hit with a direct string
     * comparison, so results stay correct.
     *
     * @param string $text  The string to hash.
     * @param int    $base  The polynomial base (number of possible byte values).
     * @param int    $prime The modulus; the result is in the range [0, $prime - 1].
     *
     * @return int The hash of $text, or 0 for an empty string.
     */
    private static function HashString(string $text, int $base, int $prime): int
    {
        $hash = 0;

        for ($character = 0; $character < strlen($text); $character++) {
            // will just return the ascii code of a charachter
            $ascii = AsciString::getAsciiCode($text[$character]);

            $hash = ($hash * $base + $ascii) % $prime;
        }

        return $hash;
    }
}
