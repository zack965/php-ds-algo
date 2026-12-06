<?php

namespace Tests\Unit\Algorithmes\Strings;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Zack\PhpDsAlgo\Algorithmes\Strings\RabinKarpAlgorithm;

class RabinKarpAlgorithmTest extends TestCase
{
    #[DataProvider('runProvider')]
    public function testRun(string $text, string $pattern, int $expected): void
    {
        $this->assertSame($expected, RabinKarpAlgorithm::run($text, $pattern));
    }

    public static function runProvider(): array
    {
        return [
            'match at the start' => ['hello world', 'hello', 0],
            'match in the middle' => ['abcdef', 'cd', 2],
            'match at the end' => ['abcdef', 'ef', 4],
            'pattern equals text' => ['abc', 'abc', 0],
            'single character text and pattern' => ['a', 'a', 0],
            'single character pattern' => ['abcabc', 'c', 2],
            'no match' => ['abcdef', 'xyz', -1],
            'single character no match' => ['a', 'b', -1],
            'partial match then mismatch' => ['abcabd', 'abd', 3],
            'returns only the first of several matches' => ['abcabcabc', 'abc', 0],
            'overlapping occurrences return the first' => ['aaaa', 'aa', 0],
            'pattern found only after a failed partial match' => ['aaab', 'aab', 1],
        ];
    }

    #[DataProvider('caseSensitivityProvider')]
    public function testSearchIsCaseSensitive(string $text, string $pattern, int $expected): void
    {
        $this->assertSame($expected, RabinKarpAlgorithm::run($text, $pattern));
    }

    public static function caseSensitivityProvider(): array
    {
        return [
            'lowercase pattern does not match uppercase text' => ['HELLO', 'hello', -1],
            'uppercase pattern does not match lowercase text' => ['hello', 'HELLO', -1],
            'only the exact-case occurrence matches' => ['Hello hello', 'hello', 6],
        ];
    }

    /**
     * Characters outside a-z all hash to 0, so these inputs produce hash hits
     * that are not real matches. The direct string comparison must reject them.
     */
    #[DataProvider('nonLowercaseProvider')]
    public function testNonLowercaseCharactersAreMatchedCorrectly(string $text, string $pattern, int $expected): void
    {
        $this->assertSame($expected, RabinKarpAlgorithm::run($text, $pattern));
    }

    public static function nonLowercaseProvider(): array
    {
        return [
            'uppercase collision is rejected' => ['AB', 'B', 1],
            'uppercase-only pattern' => ['XYZ ABC', 'ABC', 4],
            'digits' => ['order 12345', '345', 8],
            'digits collision with no real match' => ['1111', '22', -1],
            'spaces and punctuation' => ['a, b; c!', '; c', 4],
            'mixed case word' => ['Hello World', 'World', 6],
        ];
    }

    public function testHashCollisionBetweenLowercaseStringsIsNotReportedAsMatch(): void
    {
        // "ju" and "ab" have the same hash (84) with base 256 and prime 101,
        // so the first window is a spurious hit that must be skipped.
        $this->assertSame(2, RabinKarpAlgorithm::run('juab', 'ab'));
        $this->assertSame(-1, RabinKarpAlgorithm::run('ju', 'ab'));
    }

    public function testReturnsByteOffsetForMultibyteText(): void
    {
        // "naïve " is 7 bytes long because "ï" is 2 bytes in UTF-8.
        $this->assertSame(7, RabinKarpAlgorithm::run('naïve café', 'café'));
    }

    public function testMultibytePatternIsFound(): void
    {
        $this->assertSame(1, RabinKarpAlgorithm::run('aé', 'é'));
    }

    #[DataProvider('emptyPatternProvider')]
    public function testEmptyPatternReturnsZero(string $text): void
    {
        $this->assertSame(0, RabinKarpAlgorithm::run($text, ''));
    }

    public static function emptyPatternProvider(): array
    {
        return [
            'non-empty text' => ['abc'],
            'empty text' => [''],
        ];
    }

    public function testPatternLongerThanTextThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Pattern length (5) must be smaller or equal than string length (3).');

        RabinKarpAlgorithm::run('abc', 'abcde');
    }

    public function testEmptyTextWithNonEmptyPatternThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Pattern length (1) must be smaller or equal than string length (0).');

        RabinKarpAlgorithm::run('', 'a');
    }

    public function testAgreesWithStrposOnRandomInputs(): void
    {
        mt_srand(42);
        $alphabet = ['a', 'b', 'C', '1'];

        for ($round = 0; $round < 300; $round++) {
            $text = self::randomString($alphabet, mt_rand(1, 20));
            $pattern = self::randomString($alphabet, mt_rand(1, strlen($text)));

            $position = strpos($text, $pattern);
            $expected = $position === false ? -1 : $position;

            $this->assertSame(
                $expected,
                RabinKarpAlgorithm::run($text, $pattern),
                "text: '$text', pattern: '$pattern'"
            );
        }
    }

    /**
     * @param array<int, string> $alphabet
     */
    private static function randomString(array $alphabet, int $length): string
    {
        $result = '';
        for ($i = 0; $i < $length; $i++) {
            $result .= $alphabet[mt_rand(0, count($alphabet) - 1)];
        }
        return $result;
    }
}
