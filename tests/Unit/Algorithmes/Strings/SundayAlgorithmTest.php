<?php

declare(strict_types=1);

namespace Tests\Unit\Algorithmes\Strings;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Zack\PhpDsAlgo\Algorithmes\Strings\SundayAlgorithm;

/**
 * run() returns the byte offset of the first occurrence of the pattern, or -1
 * when there is none. An empty pattern matches at offset 0.
 */
class SundayAlgorithmTest extends TestCase
{
    #[DataProvider('searchProvider')]
    public function testRun(string $text, string $pattern, int $expected): void
    {
        $this->assertSame($expected, SundayAlgorithm::run($text, $pattern));
    }

    /**
     * @return array<string, array{string, string, int}>
     */
    public static function searchProvider(): array
    {
        return [
            // Empty input and lengths
            'empty pattern' => ['abc', '', 0],
            'empty text and pattern' => ['', '', 0],
            'empty text' => ['', 'a', -1],
            'pattern longer than text' => ['ab', 'abc', -1],
            'pattern equals text' => ['abc', 'abc', 0],
            'same length, different' => ['abc', 'abd', -1],
            'single character equal' => ['a', 'a', 0],
            'single character different' => ['a', 'b', -1],

            // Match position
            'match at the start' => ['hello world', 'hello', 0],
            'match in the middle' => ['ABCDEFGHI', 'CDE', 2],
            'match at the end' => ['hello world', 'world', 6],
            'single character pattern at the end' => ['abcd', 'd', 3],
            'first of several matches' => ['xabcabcabc', 'abc', 1],
            'first of overlapping matches' => ['baaaa', 'aa', 1],

            // Shift rule: decided by the character just after the window
            'next char absent from pattern, jumps past it' => ['abcxdef', 'def', 4],
            'next char is last in pattern, shifts by one' => ['xabc', 'abc', 1],
            'next char is first in pattern, shifts by length' => ['xyzabc', 'abc', 3],
            'next char repeated in pattern, uses rightmost' => ['babab', 'abab', 1],
            'several shifts before the match' => ['substring searching', 'search', 10],
            'jump goes past the end of the text' => ['abcdxe', 'abce', -1],

            // No match
            'pattern characters absent' => ['abcdef', 'xyz', -1],
            'only a prefix of the pattern at the end' => ['xxxab', 'abc', -1],
            'near misses in repetitive text' => ['aaaaaaaa', 'aab', -1],
            'near misses, then a match' => ['aaaaaaab', 'aab', 5],

            // Comparison is exact and byte based
            'case sensitive' => ['Hello', 'hello', -1],
            'numeric strings are not compared as numbers' => ['1.0', '1.00', -1],
            'equal-value numeric strings differ' => ['1e1', '010', -1],
            'digit characters' => ['1002003', '200', 3],
            'whitespace and newline' => ["a b\n\tc", "\n\t", 3],
            'null byte' => ["ab\0cd", "\0c", 2],
            'high bytes' => ["\x01\xFE\xFF", "\xFE\xFF", 1],
            'multibyte text gives a byte offset' => ['éa', 'a', 2],
            'multibyte pattern' => ['café crème', 'crème', 6],
        ];
    }

    /**
     * Compares with strpos() for every text of up to 7 characters and every
     * pattern of up to 4 characters over a two-letter alphabet.
     */
    public function testMatchesStrposOnAllShortStrings(): void
    {
        $patterns = self::allStrings(4);
        $mismatches = [];

        foreach (self::allStrings(7) as $text) {
            foreach ($patterns as $pattern) {
                $position = strpos($text, $pattern);
                $expected = $position === false ? -1 : $position;
                $actual = SundayAlgorithm::run($text, $pattern);

                if ($actual !== $expected) {
                    $mismatches[] = "run('$text', '$pattern') = $actual, expected $expected";
                }
            }
        }

        $this->assertSame([], $mismatches);
    }

    public function testFindsPatternAtTheEndOfALongText(): void
    {
        $text = str_repeat('abcdefghij', 5000) . 'needle';

        $this->assertSame(50000, SundayAlgorithm::run($text, 'needle'));
        $this->assertSame(-1, SundayAlgorithm::run($text, 'needles'));
    }

    /**
     * @return list<string> every string over {a, b} of length 0 to $maxLength
     */
    private static function allStrings(int $maxLength): array
    {
        $all = [''];
        $current = [''];

        for ($length = 1; $length <= $maxLength; $length++) {
            $next = [];
            foreach ($current as $prefix) {
                $next[] = $prefix . 'a';
                $next[] = $prefix . 'b';
            }
            $current = $next;
            $all = array_merge($all, $current);
        }

        return $all;
    }
}
