<?php

declare(strict_types=1);

namespace Zack\PhpDsAlgo\Algorithmes\Strings;

/**
 * Jaro similarity between two strings (0.0 = nothing in common, 1.0 = identical).
 *
 * UNFINISHED IMPLEMENTATION: do not use yet. run() always returns 0 for
 * non-identical strings and still prints debug output.
 *
 * @todo Track matched positions in both strings so a character is matched only once.
 * @todo Keep indexes within the bounds of each string (lengths may differ).
 * @todo Count transpositions and return the actual Jaro score.
 * @todo Remove the echo / print_r debug output and add tests.
 *
 * @internal Not part of the public API until finished.
 */
class JaroSimilarity
{
    public static function run(string $textOne, string $textTwo): float
    {
        if ($textOne === $textTwo) {
            return 1;
        }
        if (strlen($textOne) == 0 ||  strlen($textTwo) == 0) {
            return 0;
        }
        $matchWindow = max(0, floor(max(strlen($textOne), strlen($textTwo)) / 2) - 1);

        echo "Match window is : " . $matchWindow . PHP_EOL;

        $strTextOneLength = strlen($textOne);
        $strTextTwoLength = strlen($textTwo);
        $maxLength = max($strTextOneLength, $strTextTwoLength);
        $matches = [];
        $matchCount = 0;
        for ($i = 0; $i < $maxLength; $i++) {
            # code...
            $charachterOne = $textOne[$i];
            $charachterTwo = $textTwo[$i];
            if ($charachterOne === $charachterTwo) {
                $matches[] = $charachterOne;
                $matchCount++;
            } else {
                $startIndex = max(0, $i - $matchWindow);
                $endIndex = max(0, $i + $matchWindow);
                for ($j = $startIndex; $j <= $endIndex; $j++) {
                    // Check for a matching character
                    $charachterOneComparator = $textOne[$j];
                    $charachterTwoComparator = $textTwo[$j];
                    if ($charachterOne === $charachterTwoComparator) {
                        $matches[] = $charachterOne;
                        $matchCount++;
                        break;
                    }
                }
            }
        }
        print_r($matches);
        return 0;
    }
}
