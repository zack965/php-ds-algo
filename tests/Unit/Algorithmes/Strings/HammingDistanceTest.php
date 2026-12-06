<?php

namespace Tests\Unit\Algorithmes\Strings;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Zack\PhpDsAlgo\Algorithmes\Strings\HammingDistance;

class HammingDistanceTest extends TestCase
{
    #[DataProvider('distanceProvider')]
    public function testRun(string $textOne, string $textTwo, int $expected): void
    {
        $this->assertSame($expected, HammingDistance::run($textOne, $textTwo));
    }

    public static function distanceProvider(): array
    {
        return [
            'classic example' => ['karolin', 'kathrin', 3],
            'classic example with digits' => ['2173896', '2233796', 3],
            'binary strings' => ['1011101', '1001001', 2],
            'identical strings' => ['hello', 'hello', 0],
            'two empty strings' => ['', '', 0],
            'single equal character' => ['a', 'a', 0],
            'single different character' => ['a', 'b', 1],
            'every position differs' => ['abc', 'xyz', 3],
            'difference only at the start' => ['xbcd', 'abcd', 1],
            'difference only at the end' => ['abcx', 'abcd', 1],
            'same characters in a different order' => ['abcd', 'dcba', 4],
            'whitespace counts as a character' => ['a b', 'a_b', 1],
        ];
    }

    #[DataProvider('caseSensitivityProvider')]
    public function testComparisonIsCaseSensitive(string $textOne, string $textTwo, int $expected): void
    {
        $this->assertSame($expected, HammingDistance::run($textOne, $textTwo));
    }

    public static function caseSensitivityProvider(): array
    {
        return [
            'all letters differ only in case' => ['HELLO', 'hello', 5],
            'one letter differs only in case' => ['Hello', 'hello', 1],
        ];
    }

    #[DataProvider('symmetryProvider')]
    public function testDistanceIsSymmetric(string $textOne, string $textTwo): void
    {
        $this->assertSame(
            HammingDistance::run($textOne, $textTwo),
            HammingDistance::run($textTwo, $textOne)
        );
    }

    public static function symmetryProvider(): array
    {
        return [
            ['karolin', 'kathrin'],
            ['abcd', 'dcba'],
            ['', ''],
        ];
    }

    public function testComparesBytesNotCharacters(): void
    {
        // "é" is C3 A9 and "è" is C3 A8 in UTF-8: only the second byte differs.
        $this->assertSame(1, HammingDistance::run('é', 'è'));

        // "ñ" is 2 bytes (C3 B1), so it lines up with two single-byte characters.
        $this->assertSame(2, HammingDistance::run('ñ', 'ab'));
    }

    #[DataProvider('unequalLengthProvider')]
    public function testUnequalLengthsThrow(string $textOne, string $textTwo): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Both strings must have the same length.');

        HammingDistance::run($textOne, $textTwo);
    }

    public static function unequalLengthProvider(): array
    {
        return [
            'first string longer' => ['abcd', 'abc'],
            'second string longer' => ['abc', 'abcd'],
            'first string empty' => ['', 'a'],
            'second string empty' => ['a', ''],
            // Same number of characters, but "é" is 2 bytes long.
            'same character count, different byte length' => ['café', 'cafe'],
        ];
    }

    #[DataProvider('bitDistanceProvider')]
    public function testBitDistance(int $a, int $b, int $expected): void
    {
        $this->assertSame($expected, HammingDistance::bitDistance($a, $b));
    }

    public static function bitDistanceProvider(): array
    {
        return [
            'equal integers' => [5, 5, 0],
            'both zero' => [0, 0, 0],
            'same binary length' => [5, 6, 2],          // 101 vs 110
            'different binary lengths' => [1, 4, 2],    // 001 vs 100
            'one and two' => [1, 2, 2],                 // 01 vs 10
            'zero and a power of two' => [0, 8, 1],     // 0000 vs 1000
            'zero and all ones' => [0, 255, 8],
            'one is a prefix of the other' => [3, 7, 1], // 011 vs 111
            'large integers' => [1023, 1024, 11],       // 01111111111 vs 10000000000
            'two negative integers' => [-1, -2, 1],
            'negative and zero' => [-1, 0, PHP_INT_SIZE * 8],
            'negative and positive' => [-1, 5, PHP_INT_SIZE * 8 - 2],
            'max and min integer' => [PHP_INT_MAX, PHP_INT_MIN, PHP_INT_SIZE * 8],
        ];
    }

    #[DataProvider('bitDistanceSymmetryProvider')]
    public function testBitDistanceIsSymmetric(int $a, int $b): void
    {
        $this->assertSame(
            HammingDistance::bitDistance($a, $b),
            HammingDistance::bitDistance($b, $a)
        );
    }

    public static function bitDistanceSymmetryProvider(): array
    {
        return [
            [1, 4],
            [0, 255],
            [-1, 5],
        ];
    }

    public function testBitDistanceEqualsSetBitsOfXorOnRandomInputs(): void
    {
        mt_srand(42);

        for ($round = 0; $round < 300; $round++) {
            $a = mt_rand(-1_000_000, 1_000_000);
            $b = mt_rand(-1_000_000, 1_000_000);

            $expected = substr_count(decbin($a ^ $b), '1');

            $this->assertSame($expected, HammingDistance::bitDistance($a, $b), "a: $a, b: $b");
        }
    }
}
