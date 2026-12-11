<?php

namespace Tests\Unit\Algorithmes\Strings;

use ErrorException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Zack\PhpDsAlgo\Algorithmes\Strings\RunLengthEncoding;

/**
 * decode() is only ever given strings that encode() produced, so every input
 * in this class is a real encode() output (testEveryInputIsAnEncodeOutput()
 * enforces that). Malformed input is out of scope.
 *
 * In both modes:
 *   - default mode: decode(encode($s))       === $s
 *   - escape mode:  decode(encode($s, true)) === escape($s), where escape()
 *     turns "\" into "\\" and \n \r \t \0 \v \f into "\n" "\r" "\t" "\0"
 *     "\v" "\f" (decode() does not undo escaping)
 * and, since encode() output is canonical, encode(decode($x)) === $x for
 * every such output $x. Every expected output in RunLengthEncodingEncodeTest
 * is decoded here, so a case added there is covered here automatically.
 *
 * What encode() output looks like: "<char><count>" runs joined by "|", e.g.
 * "a10|b20|c2|h6", where
 *   - <char> is any of the 256 byte values, including a digit, "|", a space,
 *     a control byte or one byte of a multibyte UTF-8 character;
 *   - <count> is a decimal number >= 1 with no leading zeros;
 *   - two neighbouring runs never have the same <char>;
 *   - the empty string encodes to "".
 *
 * Whitespace is data: decode() does not trim its input.
 *
 * decode() does not undo escape mode: escaped text such as "\1|n1" decodes
 * to the two characters "\n", not to a newline.
 *
 * decode() must not raise PHP warnings/notices. Anything it prints (debug
 * output) is ignored.
 */
class RunLengthEncodingDecodeTest extends TestCase
{
    private static function byteLabel(string $byte): string
    {
        return sprintf('byte 0x%02X', ord($byte));
    }

    /**
     * Calls decode(), turns any PHP warning/notice/deprecation into a test
     * failure (phpunit.xml does not fail on warnings by itself) and discards
     * anything printed, so debug output does not affect the result.
     */
    private static function decode(string $text): string
    {
        set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
            throw new ErrorException($message, 0, $severity, $file, $line);
        });
        ob_start();

        try {
            return RunLengthEncoding::decode($text);
        } finally {
            ob_end_clean();
            restore_error_handler();
        }
    }

    // ------------------------------------------------------------------
    // Valid input: hand-written cases
    // ------------------------------------------------------------------

    #[DataProvider('validProvider')]
    public function testDecodeValidInput(string $encoded, string $expected): void
    {
        $this->assertSame($expected, self::decode($encoded));
    }

    public static function validProvider(): array
    {
        return [
            // Basics
            'empty string' => ['', ''],
            'single run of one' => ['a1', 'a'],
            'classic example' => ['a3|b2|c1', 'aaabbc'],
            'format example' => [
                'a10|b20|c2|h6',
                str_repeat('a', 10) . str_repeat('b', 20) . 'cc' . str_repeat('h', 6),
            ],
            'no repeated characters' => ['a1|b1|c1', 'abc'],
            'same character in separate runs' => ['a2|b1|a2', 'aabaa'],
            'case sensitive' => ['a1|A2|a1', 'aAAa'],

            // Counts
            'count of nine' => ['a9', str_repeat('a', 9)],
            'count of ten' => ['a10', str_repeat('a', 10)],
            'count of eleven' => ['a11', str_repeat('a', 11)],
            'count of ninety-nine' => ['a99', str_repeat('a', 99)],
            'count of one hundred' => ['a100', str_repeat('a', 100)],
            'count of one thousand' => ['a1000', str_repeat('a', 1000)],
            'count of one hundred thousand' => ['a100000', str_repeat('a', 100000)],
            'two runs of ten' => ['a10|b10', str_repeat('a', 10) . str_repeat('b', 10)],
            'multi-digit count followed by more runs' => ['a12|b1', str_repeat('a', 12) . 'b'],
            'multi-digit count in a later run' => ['a1|b1|c10', 'ab' . str_repeat('c', 10)],
            'count of one hundred between runs' => ['a1|b100|c1', 'a' . str_repeat('b', 100) . 'c'],

            // Digits as the run character
            'run of the character "0"' => ['01', '0'],
            'digit character' => ['13', '111'],
            'digit character with multi-digit count' => ['110', str_repeat('1', 10)],
            'run of ten zeros' => ['010', str_repeat('0', 10)],
            'run of ten nines' => ['910', str_repeat('9', 10)],
            'run of ten then ten zeros' => ['a10|010', str_repeat('a', 10) . str_repeat('0', 10)],
            'letter followed by digit' => ['a1|11', 'a1'],
            'only digit runs' => ['12|21|32', '11233'],

            // "|" as the run character
            'separator character' => ['|2', '||'],
            'separator character with multi-digit count' => ['|10', str_repeat('|', 10)],
            'separator character between runs' => ['a1||2|b1', 'a||b'],
            'separator character then digit character' => ['|1|11||1|22', '|1|22'],

            // Whitespace is data
            'single space' => [' 1', ' '],
            'inner whitespace' => ['a1| 2|b1', 'a  b'],
            'leading whitespace run' => [' 3|a1', '   a'],
            'leading and trailing spaces' => [' 2|a1|b1| 2', '  ab  '],
            'trailing newline' => ["l1|i1|n1|e1|\n1", "line\n"],
            'run of newlines' => ["\n3", "\n\n\n"],
            'whitespace only' => [" 1|\t1|\n1| 1", " \t\n "],
            'tab between runs of ten' => ["a10|\t1|b10", str_repeat('a', 10) . "\t" . str_repeat('b', 10)],

            // Control and high bytes are data
            'carriage return and vertical tab' => ["\r1|\x0B1|a1", "\r\x0Ba"],
            'null bytes' => ["a1|\x002", "a\0\0"],
            'only null bytes' => ["\x003", "\0\0\0"],
            'form feed' => ["a1|\f1|b1", "a\fb"],
            'escape byte' => ["\x1B2", "\x1B\x1B"],
            'delete byte' => ["\x7F2", "\x7F\x7F"],
            'byte 0xFF' => ["\xFF2", "\xFF\xFF"],

            // Backslashes are ordinary characters (no unescaping)
            'backslash' => ['a1|\\1|b1', 'a\\b'],
            'run of backslashes' => ['\\3', '\\\\\\'],
            'escape-looking runs stay as text' => ['\\1|n1', '\\n'],
            'escape-mode output is not unescaped' => ['l1|i1|n1|e1|\\1|n1', 'line\\n'],

            // Multibyte characters are runs of bytes
            'multibyte character byte runs' => ["\xC31|\xA91", 'é'],
            'multibyte character repeated' => ["\xC31|\xA91|\xC31|\xA91", 'éé'],
            'emoji byte runs' => ["\xF01|\x9F1|\x911|\x8D1", '👍'],

            // Long input
            'one thousand runs' => [
                implode('|', array_fill(0, 1000, 'a1|b2')),
                str_repeat('abb', 1000),
            ],
        ];
    }

    // ------------------------------------------------------------------
    // Valid input: every byte value as the run character
    // ------------------------------------------------------------------

    #[DataProvider('everyByteProvider')]
    public function testDecodeAcceptsEveryByteAsRunCharacter(string $byte): void
    {
        $this->assertSame($byte, self::decode($byte . '1'), 'count 1');
        $this->assertSame(str_repeat($byte, 3), self::decode($byte . '3'), 'count 3');
        $this->assertSame(str_repeat($byte, 12), self::decode($byte . '12'), 'count 12');
        $this->assertSame(str_repeat($byte, 100), self::decode($byte . '100'), 'count 100');

        // Between two other runs. Built with encode() because if $byte is
        // "x" or "y" the runs merge, and only encode() output is valid input.
        $text = 'x' . $byte . $byte . 'y';
        $this->assertSame($text, self::decode(RunLengthEncoding::encode($text)), 'between runs');
    }

    public static function everyByteProvider(): array
    {
        $cases = [];
        foreach (range(0, 255) as $code) {
            $cases[self::byteLabel(chr($code))] = [chr($code)];
        }

        return $cases;
    }

    // ------------------------------------------------------------------
    // Round trip with encode() in default mode
    // ------------------------------------------------------------------

    #[DataProvider('roundTripProvider')]
    public function testDecodeReversesEncode(string $text): void
    {
        $this->assertSame($text, self::decode(RunLengthEncoding::encode($text)));
    }

    public static function roundTripProvider(): array
    {
        $cases = [
            'empty string' => [''],
            'the string "0"' => ['0'],
            'single character' => ['z'],
            'classic example' => ['aaabbc'],
            'format example' => [str_repeat('a', 10) . str_repeat('b', 20) . 'cc' . str_repeat('h', 6)],
            'no repeated characters' => ['abcdef'],
            'runs of up to nine' => ['aaaaaaaaabbbbbbbbbc'],
            'runs longer than nine' => [str_repeat('x', 15) . str_repeat('y', 120)],
            'run of one thousand' => [str_repeat('q', 1000)],
            'mixed case and digits' => ['AAaa1122'],
            'letters followed by digits' => ['a1b22c333'],
            'run of ten then ten zeros' => [str_repeat('a', 10) . str_repeat('0', 10)],
            'long run of digits' => [str_repeat('7', 25)],
            'separator characters' => ['a||b|||c'],
            'separator followed by digits' => ['|1|22'],
            'inner whitespace' => ['a  b'],
            'leading and trailing spaces' => ['  ab  '],
            'trailing newline' => ["line\n"],
            'whitespace only' => [" \t\n "],
            'control characters' => ["\r\n\0\x0B\x0B\f"],
            'backslashes' => ['a\\b\\\\n'],
            'multibyte characters' => ['ééàüß日本語'],
            'emoji' => ['👍👍'],
            'all 256 bytes once' => [implode('', array_map('chr', range(0, 255)))],
            'all 256 bytes twice each' => [implode('', array_map(static fn (int $c): string => str_repeat(chr($c), 2), range(0, 255)))],
        ];

        // Deterministic pseudo-random strings drawn from bytes that tend to
        // confuse a parser: digits, "|", whitespace, backslash, null, 0xFF.
        $alphabet = ['a', 'b', '0', '1', '9', '|', ' ', "\n", '\\', "\0", "\xFF"];
        mt_srand(20261211);
        for ($i = 0; $i < 50; $i++) {
            $text = '';
            $length = mt_rand(1, 40);
            for ($j = 0; $j < $length; $j++) {
                $text .= str_repeat($alphabet[mt_rand(0, count($alphabet) - 1)], mt_rand(1, 12));
            }
            $cases['random string #' . $i] = [$text];
        }
        mt_srand();

        return $cases;
    }

    // ------------------------------------------------------------------
    // Every output of encode(): taken from RunLengthEncodingEncodeTest
    // ------------------------------------------------------------------

    /**
     * What escape mode does to the text before run-length encoding.
     * strtr() replaces in a single pass, so "\" is never escaped twice.
     */
    private static function escape(string $text): string
    {
        return strtr($text, [
            '\\' => '\\\\',
            "\n" => '\\n',
            "\r" => '\\r',
            "\t" => '\\t',
            "\0" => '\\0',
            "\x0B" => '\\v',
            "\f" => '\\f',
        ]);
    }

    #[DataProvider('encodeTestDefaultOutputProvider')]
    public function testDecodeReversesEveryDefaultEncodeTestOutput(string $encoded, string $original): void
    {
        $this->assertSame($original, self::decode($encoded));
    }

    /** [expected encode() output, original text] for every default-mode case of the encode test. */
    public static function encodeTestDefaultOutputProvider(): array
    {
        $cases = [];
        foreach (RunLengthEncodingEncodeTest::encodeProvider() as $name => [$original, $encoded]) {
            $cases[$name] = [$encoded, $original];
        }

        return $cases;
    }

    #[DataProvider('encodeTestEscapeOutputProvider')]
    public function testDecodeReturnsEscapedTextForEveryEscapeEncodeTestOutput(string $encoded, string $escaped): void
    {
        $this->assertSame($escaped, self::decode($encoded));
    }

    /** [expected encode(..., true) output, escaped original text] for every escape-mode case of the encode test. */
    public static function encodeTestEscapeOutputProvider(): array
    {
        $cases = [];
        foreach (RunLengthEncodingEncodeTest::escapeProvider() as $name => [$original, $encoded]) {
            $cases[$name] = [$encoded, self::escape($original)];
        }

        return $cases;
    }

    #[DataProvider('everyEncodeOutputProvider')]
    public function testEncodeOfDecodeGivesBackEveryEncodeOutput(string $encoded): void
    {
        // encode() output is canonical: no zero counts, no leading zeros,
        // no two neighbouring runs of the same byte. So decoding it and
        // encoding again must give exactly the same string.
        $this->assertSame($encoded, RunLengthEncoding::encode(self::decode($encoded)));
    }

    public static function everyEncodeOutputProvider(): array
    {
        $cases = [];
        foreach (self::encodeTestDefaultOutputProvider() as $name => [$encoded]) {
            $cases['default: ' . $name] = [$encoded];
        }
        foreach (self::encodeTestEscapeOutputProvider() as $name => [$encoded]) {
            $cases['escape: ' . $name] = [$encoded];
        }
        foreach (self::escapeRoundTripProvider() as $name => [$text]) {
            $cases['escape round trip: ' . $name] = [RunLengthEncoding::encode($text, true)];
        }

        return $cases;
    }

    // ------------------------------------------------------------------
    // Escape mode: decode(encode($s, true)) === escape($s)
    // ------------------------------------------------------------------

    #[DataProvider('escapeRoundTripProvider')]
    public function testDecodeOfEscapeModeOutputGivesEscapedText(string $text): void
    {
        $this->assertSame(self::escape($text), self::decode(RunLengthEncoding::encode($text, true)));
    }

    public static function escapeRoundTripProvider(): array
    {
        $cases = [
            'empty string' => [''],
            'plain text' => ['aaabbc'],
            'nothing to escape keeps the default output' => ['a||b  c00'],
            'each special byte once' => ["\\\n\r\t\0\x0B\f"],
            'each special byte repeated' => ["\\\\\n\n\r\r\t\t\0\0\x0B\x0B\f\f"],
            'special bytes between letters' => ["a\nb\rc\td\0e\x0Bf\fg\\h"],
            'run of ten newlines' => [str_repeat("\n", 10)],
            'run of ten backslashes' => [str_repeat('\\', 10)],
            'text that already looks escaped' => ['\\n\\r\\t\\0\\v\\f\\\\'],
            'escaped null then digits' => ["\x00123"],
            'newline then the letter n' => ["\nn"],
            'backslash then the letter n' => ['\\nn'],
            'separator and digits around specials' => ["|1\n|2\t|3"],
            'all 256 bytes once' => [implode('', array_map('chr', range(0, 255)))],
            'multibyte characters' => ["é\n日本\t👍"],
        ];

        $alphabet = ['a', 'n', '0', '1', '|', ' ', '\\', "\n", "\r", "\t", "\0", "\x0B", "\f", "\xFF"];
        mt_srand(20261212);
        for ($i = 0; $i < 50; $i++) {
            $text = '';
            $length = mt_rand(1, 40);
            for ($j = 0; $j < $length; $j++) {
                $text .= str_repeat($alphabet[mt_rand(0, count($alphabet) - 1)], mt_rand(1, 12));
            }
            $cases['random string #' . $i] = [$text];
        }
        mt_srand();

        return $cases;
    }

    // ------------------------------------------------------------------
    // Counts at every digit-length boundary, in both modes
    // ------------------------------------------------------------------

    #[DataProvider('countBoundaryProvider')]
    public function testDecodeHandlesCountsAtDigitBoundaries(string $text, bool $escape): void
    {
        $encoded = RunLengthEncoding::encode($text, $escape);

        $this->assertSame($escape ? self::escape($text) : $text, self::decode($encoded));
    }

    public static function countBoundaryProvider(): array
    {
        $cases = [];
        foreach ([1, 9, 10, 11, 99, 100, 101, 999, 1000, 9999, 10000, 99999, 100000] as $count) {
            foreach (['a' => 'letter', '7' => 'digit', '|' => 'separator', "\n" => 'newline'] as $byte => $label) {
                $text = 'x' . str_repeat((string) $byte, $count) . 'y';
                $cases["$label x$count, default"] = [$text, false];
                $cases["$label x$count, escape"] = [$text, true];
            }
        }

        return $cases;
    }

    // ------------------------------------------------------------------
    // Guard: every input above is a real encode() output
    // ------------------------------------------------------------------

    #[DataProvider('handWrittenInputProvider')]
    public function testEveryInputIsAnEncodeOutput(string $encoded, string $original): void
    {
        // Uses only encode(), so it holds even while decode() is broken.
        // If this fails, the test data contains a string encode() cannot
        // produce and the case should be fixed or removed.
        $this->assertSame($encoded, RunLengthEncoding::encode($original));
    }

    /** Every hand-written [encoded, decoded] pair in this class. */
    public static function handWrittenInputProvider(): array
    {
        $cases = [];
        foreach (self::validProvider() as $name => [$encoded, $decoded]) {
            $cases['valid: ' . $name] = [$encoded, $decoded];
        }
        foreach (self::everyByteProvider() as $name => [$byte]) {
            foreach (['1' => 1, '3' => 3, '12' => 12, '100' => 100] as $count => $times) {
                $cases["every byte: $name x$count"] = [$byte . $count, str_repeat($byte, $times)];
            }
        }

        return $cases;
    }
}
