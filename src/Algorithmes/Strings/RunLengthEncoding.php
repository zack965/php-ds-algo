<?php

namespace Zack\PhpDsAlgo\Algorithmes\Strings;

use InvalidArgumentException;
use Zack\PhpDsAlgo\Constants\ErrorMessages;

/**
 * Run-length encoding (RLE) of byte strings.
 *
 * Each run of identical bytes is written as the byte followed by its count,
 * and runs are joined by "|":
 *
 *     encode('aaaaaaaaaabbbbbbbbbbbbbbbbbbbbcchhhhhh') === 'a10|b20|c2|h6'
 *     decode('a10|b20|c2|h6') === 'aaaaaaaaaabbbbbbbbbbbbbbbbbbbbcchhhhhh'
 *
 * Works on bytes, not characters: a multibyte UTF-8 character is encoded as
 * one run per byte and still round-trips. Any byte can be a run character,
 * including digits, "|" and whitespace, because every run character is
 * exactly one byte and is always followed by its count.
 *
 * Time complexity: decode() is O(n + m) for n input bytes and m output bytes.
 * encode() rewrites the count with substr_replace() on every repeated byte,
 * which copies the output built so far, so it is O(n * k) for k output bytes
 * (O(n^2) in the worst case, e.g. many runs that are each repeated).
 */
class RunLengthEncoding
{
    /**
     * Run-length encode a string.
     *
     * Every run is "<byte><count>" with a count >= 1 and no leading zeros;
     * runs are joined by "|". Neighbouring runs never share the same byte.
     * Whitespace is kept as data (the input is not trimmed).
     *
     * With $escapeSpecialCharacters = true, the text is escaped before it is
     * encoded: "\" becomes "\\" and the bytes \n \r \t \0 \v \f become the
     * two-character sequences "\n" "\r" "\t" "\0" "\v" "\f", so the output
     * contains none of those raw bytes. decode() does not undo this escaping.
     *
     * Examples:
     *     encode('aaabbc')          === 'a3|b2|c1'
     *     encode('a||b')            === 'a1||2|b1'
     *     encode("a\n")             === "a1|\n1"
     *     encode("a\n", true)       === 'a1|\1|n1'
     *     encode('')                === ''
     *
     * @param string $text                    The text to encode (any bytes).
     * @param bool   $escapeSpecialCharacters Escape "\", \n, \r, \t, \0, \v and \f
     *                                        before encoding. Defaults to false.
     *
     * @return string The encoded string, or '' for an empty input.
     */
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

    /**
     * Decode a string produced by encode().
     *
     * Reads one byte as the run character, then the decimal digits that
     * follow it as the count, repeats the byte that many times, and skips
     * the "|" separator before the next run.
     *
     * Only output of encode() is supported: other strings (a missing count,
     * a separator other than "|", trailing bytes, ...) are not validated and
     * give an unspecified result. Escaped output of encode(..., true) decodes
     * to the escaped text; the escaping is not undone.
     *
     * Examples:
     *     decode('a3|b2|c1')        === 'aaabbc'
     *     decode('a1||2|b1')        === 'a||b'
     *     decode('a1|\1|n1')        === 'a\n' (backslash + "n", not a newline)
     *     decode('')                === ''
     *
     * @param string $text A string returned by encode().
     *
     * @return string The decoded text, or '' for an empty input.
     *
     * @throws InvalidArgumentException With ErrorMessages::RLE_INVALID_CHARACTERS
     *                                  if the first byte is not a string. Note:
     *                                  a byte of a string is always a string,
     *                                  so this check never triggers.
     */
    public static function decode(string $text): string
    {
        if ($text === '') {
            return '';
        }
        if (!is_string($text[0])) {
            throw new InvalidArgumentException(ErrorMessages::RLE_INVALID_CHARACTERS);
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
