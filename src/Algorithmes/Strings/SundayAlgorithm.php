<?php

declare(strict_types=1);

namespace Zack\PhpDsAlgo\Algorithmes\Strings;


class SundayAlgorithm
{
    public static function run(string $string, string $pattern): int
    {
        if ($pattern === '') {
            return 0;
        }
        if ($string === '') {
            return -1;
        }
        $patternLength = strlen($pattern);
        $textLength = strlen($string);
        $index = 0;
        if ($patternLength > $textLength) {
            return -1;
        }
        $maxIndex = $textLength - $patternLength;

        $letterString = substr($string, $index, $patternLength);


        while ($index <= $maxIndex) {
            $letterString = substr($string, $index, $patternLength);
            if ($letterString === $pattern) {
                return $index;
            } else {
                if ($index + $patternLength >= $textLength) {
                    return -1;
                }
                $nextLetterOutOfWindow = $string[$index + $patternLength];
                $lastPositionOfPattern = self::getLastPosition($pattern, $nextLetterOutOfWindow);
                $shift = $patternLength - $lastPositionOfPattern;
                $index = $index + $shift;
            }
        }

        return -1;
    }
    private static function getLastPosition(string $pattern, string $letter): int
    {
        for ($i = strlen($pattern) - 1; $i >= 0; $i--) {
            if ($pattern[$i] === $letter) {
                return $i;
            }
        }
        return -1;
    }
}
