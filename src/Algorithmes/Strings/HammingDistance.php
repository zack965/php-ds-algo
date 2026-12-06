<?php

namespace Zack\PhpDsAlgo\Algorithmes\Strings;

/**
 * Hamming distance between two strings of equal length.
 *
 * Counts the positions at which the two strings differ. Unlike Levenshtein
 * distance, only substitutions are counted: no insertions or deletions, which
 * is why both strings must have the same length.
 *
 * Time complexity: O(n), space complexity: O(1), where n is the length of
 * either string.
 */
class HammingDistance
{
    /**
     * Returns the number of positions at which the two strings differ.
     *
     * The comparison is case sensitive and works on bytes, not characters:
     * lengths are measured with strlen(), and each byte is compared with ===.
     * A multibyte UTF-8 character therefore counts as several positions, and
     * two different characters of the same byte length can add 1 or more to
     * the distance depending on how many of their bytes differ.
     *
     * @param string $textOne The first string.
     * @param string $textTwo The second string; must have the same byte length as $textOne.
     *
     * @return int The Hamming distance, from 0 (identical strings, including
     *             two empty strings) up to the byte length of the strings.
     *
     * @throws \InvalidArgumentException If the strings do not have the same byte length.
     */
    public static function run(string $textOne, string $textTwo): int
    {
        if (strlen($textOne) !== strlen($textTwo)) {
            throw new \InvalidArgumentException("Both strings must have the same length.");
        }

        $length = strlen($textOne);
        $counter = 0;
        for ($i = 0; $i < $length; $i++) {
            if ($textOne[$i] !== $textTwo[$i]) {
                $counter++;
            }
        }
        return $counter;
    }

    /**
     * Returns the number of bit positions at which two integers differ.
     *
     * Both integers are converted to binary with decbin() and left-padded with
     * zeros to the same length, then compared with run(). The padding matters:
     * decbin() drops leading zeros, so without it 1 ("1") and 2 ("10") would
     * have different lengths.
     *
     * Negative integers are compared in their two's complement form, the way
     * decbin() returns them: always PHP_INT_SIZE * 8 bits (64 on 64-bit PHP).
     * For example, bitDistance(-1, 0) is 64.
     *
     * The result equals the number of set bits in ($a ^ $b).
     *
     * @param int $a The first integer.
     * @param int $b The second integer.
     *
     * @return int The bitwise Hamming distance, from 0 (equal integers) up to
     *             PHP_INT_SIZE * 8.
     */
    public static function bitDistance(int $a, int $b): int
    {
        $binaryA = decbin($a);
        $binaryB = decbin($b);

        $length = max(strlen($binaryA), strlen($binaryB));
        $binaryA = str_pad($binaryA, $length, '0', STR_PAD_LEFT);
        $binaryB = str_pad($binaryB, $length, '0', STR_PAD_LEFT);

        return self::run($binaryA, $binaryB);
    }
}
