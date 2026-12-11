<?php

namespace Zack\PhpDsAlgo\Algorithmes\Strings;

use InvalidArgumentException;
use Zack\PhpDsAlgo\Constants\ErrorMessages;

class RunLengthEncoding
{
    public static function encode(string $text, bool $escapeSpecialCharacters = false): string
    {
        if ($text === '') {
            return '';
        }
        if ($escapeSpecialCharacters) {
            $text = str_replace("\\", '\\\\', $text);
            $text = str_replace("\n", '\\n', $text);
            $text = str_replace("\r", '\\r', $text);
            $text = str_replace("\t", '\\t', $text);
            $text = str_replace("\0", '\\0', $text);
            $text = str_replace("\v", '\\v', $text);
            $text = str_replace("\f", '\\f', $text);
        }

        $stringCompressed = $text[0] . "1";

        $stringCompressed = $text[0] . "1";
        $currentCharachter = $text[0];
        $currentCounter = 1;

        for ($i = 1; $i < strlen($text); $i++) {

            $char = $text[$i];

            if ($currentCharachter === $char) {
                $currentCharachter = $char;
                $previousCounter = $currentCounter;
                $currentCounter++;

                $counterStringCount = strlen((string) $previousCounter);

                $stringCompressed = substr_replace(
                    $stringCompressed,
                    (string) $currentCounter,
                    -$counterStringCount
                );
            } else {
                $currentCounter = 1;
                $currentCharachter = $char;
                $stringCompressed .= "|" . $currentCharachter . $currentCounter;
            }
        }
        return $stringCompressed;
    }
    public static function decode(string $text): string
    {
        if ($text === '') {
            return '';
        }
        if (!is_string($text[0])) {
            throw new InvalidArgumentException("ErrorMessages::INVALID_CHARACTERS");
        }
        $index = 0;

        $decompressedString = "";
        while (isset($text[$index])) {
            $charachter = $text[$index];
            $numberStr = "";
            $nextPointer = $index + 1;

            while (isset($text[$nextPointer]) && is_numeric($text[$nextPointer])) {
                $numberStr .= $text[$nextPointer];
                $nextPointer++;
            }
            $decompressedString .= str_repeat($charachter, (int)$numberStr);
            $index = $nextPointer + 1;
        }
        return $decompressedString;
    }
}
