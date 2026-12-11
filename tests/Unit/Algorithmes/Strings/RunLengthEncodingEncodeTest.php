<?php

namespace Tests\Unit\Algorithmes\Strings;

use ErrorException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Zack\PhpDsAlgo\Algorithmes\Strings\RunLengthEncoding;

/**
 * Encoded format: "<char><count>" runs joined by "|", e.g. "a10|b20|c2|h6".
 *
 * Each run is exactly one character (any byte, including a digit, "|" or
 * whitespace) followed by one or more ASCII digits.
 *
 * Default mode ($escapeSpecialCharacters = false): every byte is data and is
 * kept as is, so whitespace and control bytes appear raw in the output and
 * decode(encode($s)) === $s for every string $s. "Character" means byte: a
 * multibyte UTF-8 character is encoded as one run per byte.
 *
 * Escape mode ($escapeSpecialCharacters = true): before run-length encoding,
 * "\" becomes "\\" and the bytes \n \r \t \0 \v \f become the two-character
 * sequences "\n" "\r" "\t" "\0" "\v" "\f". The escaped text is then encoded
 * byte by byte like any other text, so the output contains none of those raw
 * bytes. Other bytes (including "|", spaces and multibyte characters) are not
 * escaped.
 *
 * encode() must never raise a PHP warning or notice, in either mode.
 */
class RunLengthEncodingEncodeTest extends TestCase
{
    /**
     * Calls encode() and turns any PHP warning/notice/deprecation into a
     * test failure, since phpunit.xml does not fail on warnings by itself.
     */
    private static function encode(string $text, ?bool $escape = null): string
    {
        set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        try {
            return $escape === null
                ? RunLengthEncoding::encode($text)
                : RunLengthEncoding::encode($text, $escape);
        } finally {
            restore_error_handler();
        }
    }

    #[DataProvider('encodeProvider')]
    public function testEncodeWithDefaultArguments(string $text, string $expected): void
    {
        $this->assertSame($expected, self::encode($text));
    }

    #[DataProvider('encodeProvider')]
    public function testEncodeWithEscapingDisabled(string $text, string $expected): void
    {
        $this->assertSame($expected, self::encode($text, false));
    }

    public static function encodeProvider(): array
    {
        return [
            'empty string' => ['', ''],
            'format example' => [
                str_repeat('a', 10) . str_repeat('b', 20) . 'cc' . str_repeat('h', 6),
                'a10|b20|c2|h6',
            ],
            'classic example' => ['aaabbc', 'a3|b2|c1'],
            'single character' => ['a', 'a1'],
            'the string "0" is not treated as empty' => ['0', '01'],
            'no repeated characters' => ['abc', 'a1|b1|c1'],
            'one long run' => ['aaaaa', 'a5'],
            'run of nine' => [str_repeat('a', 9), 'a9'],
            'run of ten' => [str_repeat('a', 10), 'a10'],
            'run of eleven' => [str_repeat('a', 11), 'a11'],
            'multi-digit run followed by another run' => [str_repeat('a', 12) . 'b', 'a12|b1'],
            'run of ninety-nine' => [str_repeat('a', 99), 'a99'],
            'run of one hundred' => [str_repeat('a', 100), 'a100'],
            'run of one thousand' => [str_repeat('a', 1000), 'a1000'],
            'count crosses 9 to 10 in a later run' => ['ab' . str_repeat('c', 10), 'a1|b1|c10'],
            'count crosses 99 to 100 in a later run' => ['a' . str_repeat('b', 100) . 'c', 'a1|b100|c1'],
            'same character in separate runs' => ['aabaa', 'a2|b1|a2'],
            'case sensitive' => ['aAAa', 'a1|A2|a1'],
            'digits are encoded like any character' => ['111', '13'],
            'digit run of ten' => [str_repeat('1', 10), '110'],
            'run of ten zeros' => [str_repeat('0', 10), '010'],
            'letter followed by digit' => ['a1', 'a1|11'],
            'separator character is encoded like any character' => ['||', '|2'],
            'separator character between letters' => ['a||b', 'a1||2|b1'],
            'inner whitespace is a character' => ['a  b', 'a1| 2|b1'],
            'leading and trailing spaces are kept' => ['  ab  ', ' 2|a1|b1| 2'],
            'single space' => [' ', ' 1'],
            'trailing newline is kept raw' => ["line\n", "l1|i1|n1|e1|\n1"],
            'run of newlines is kept raw' => ["\n\n\n", "\n3"],
            'whitespace only is kept raw' => [" \t\n ", " 1|\t1|\n1| 1"],
            'carriage return and vertical tab are kept raw' => ["\r\x0Ba", "\r1|\x0B1|a1"],
            'null byte is kept raw' => ["a\0\0", "a1|\x002"],
            'form feed is kept raw' => ["a\fb", "a1|\f1|b1"],
            'tab between runs of ten is kept raw' => [str_repeat('a', 10) . "\t" . str_repeat('b', 10), "a10|\t1|b10"],
            'backslash is not doubled' => ['a\\b', 'a1|\\1|b1'],
            'run of backslashes is not doubled' => ['\\\\\\', '\\3'],
            'escape-looking text is kept as is' => ['\\n', '\\1|n1'],
            'multibyte character is encoded byte by byte' => ['é', "\xC31|\xA91"],
        ];
    }

    #[DataProvider('escapeProvider')]
    public function testEncodeWithEscapingEnabled(string $text, string $expected): void
    {
        $this->assertSame($expected, self::encode($text, true));
    }

    public static function escapeProvider(): array
    {
        return [
            // Nothing to escape: same result as the default mode.
            'empty string' => ['', ''],
            'single character' => ['a', 'a1'],
            'plain text' => ['aaabbc', 'a3|b2|c1'],
            'run of ten' => [str_repeat('a', 10), 'a10'],
            'digits' => ['111', '13'],
            'spaces are not escaped' => ['a  b', 'a1| 2|b1'],
            'separator character is not escaped' => ['a||b', 'a1||2|b1'],
            'multibyte character is not escaped' => ['é', "\xC31|\xA91"],

            // Each special byte becomes "\" + letter, then gets encoded.
            'newline' => ["\n", '\\1|n1'],
            'carriage return' => ["\r", '\\1|r1'],
            'tab' => ["\t", '\\1|t1'],
            'null byte' => ["\0", '\\1|01'],
            'vertical tab' => ["\x0B", '\\1|v1'],
            'form feed' => ["\f", '\\1|f1'],
            'backslash is doubled' => ['\\', '\\2'],

            // Escaping happens before run-length encoding.
            'trailing newline' => ["line\n", 'l1|i1|n1|e1|\\1|n1'],
            'run of newlines is no longer one run' => ["\n\n\n", '\\1|n1|\\1|n1|\\1|n1'],
            'run of tabs' => ["\t\t", '\\1|t1|\\1|t1'],
            'run of backslashes doubles the count' => ['\\\\\\', '\\6'],
            'backslash between letters' => ['a\\b', 'a1|\\2|b1'],
            'carriage return and vertical tab' => ["\r\x0Ba", '\\1|r1|\\1|v1|a1'],
            'null bytes' => ["a\0\0", 'a1|\\1|01|\\1|01'],
            'null byte followed by digit' => ["\x001", '\\1|01|11'],
            'tab between runs of ten' => [str_repeat('a', 10) . "\t" . str_repeat('b', 10), 'a10|\\1|t1|b10'],

            // A real newline and the text "\n" must not encode to the same output.
            'text that looks like an escape' => ['\\n', '\\2|n1'],
            'text that looks like an escaped backslash' => ['\\\\', '\\4'],
        ];
    }

    public function testEscapeModeOutputContainsNoRawSpecialBytes(): void
    {
        $output = self::encode("a\n\r\t\0\x0B\fb", true);

        $this->assertSame('a1|\\1|n1|\\1|r1|\\1|t1|\\1|01|\\1|v1|\\1|f1|b1', $output);
        $this->assertSame(strcspn($output, "\n\r\t\0\x0B\f"), strlen($output));
    }

    public function testEscapeModeKeepsDistinctInputsDistinct(): void
    {
        $this->assertNotSame(self::encode("\n", true), self::encode('\\n', true));
        $this->assertNotSame(self::encode("\0", true), self::encode('\\0', true));
        $this->assertNotSame(self::encode('\\', true), self::encode('\\\\', true));
    }
}
