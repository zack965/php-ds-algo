<?php

namespace Tests\Unit\Algorithmes\Strings;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Zack\PhpDsAlgo\Algorithmes\Strings\NaiveAlgorithmPatternSearch;

class NaiveAlgorithmPatternSearchTest extends TestCase
{
    /**
     * @param array<int, array{start_index: int, end_index: int}> $expected
     */
    #[DataProvider('searchProvider')]
    public function testRun(string $text, string $pattern, array $expected): void
    {
        $this->assertSame($expected, NaiveAlgorithmPatternSearch::run($text, $pattern));
    }

    public static function searchProvider(): array
    {
        return [
            'pattern equals text' => [
                'abc',
                'abc',
                [['start_index' => 0, 'end_index' => 3]],
            ],
            'single character, single hit' => [
                'abc',
                'b',
                [['start_index' => 1, 'end_index' => 2]],
            ],
            'single character, many hits' => [
                'banana',
                'a',
                [
                    ['start_index' => 1, 'end_index' => 2],
                    ['start_index' => 3, 'end_index' => 4],
                    ['start_index' => 5, 'end_index' => 6],
                ],
            ],
            'match at the start' => [
                'hello world',
                'hello',
                [['start_index' => 0, 'end_index' => 5]],
            ],
            'match at the end' => [
                'hello world',
                'world',
                [['start_index' => 6, 'end_index' => 11]],
            ],
            'match in the middle' => [
                'xxabcxx',
                'abc',
                [['start_index' => 2, 'end_index' => 5]],
            ],
            'several separate matches' => [
                'abcXabcXabc',
                'abc',
                [
                    ['start_index' => 0, 'end_index' => 3],
                    ['start_index' => 4, 'end_index' => 7],
                    ['start_index' => 8, 'end_index' => 11],
                ],
            ],
            'no match, first char absent' => [
                'abcd',
                'xy',
                [],
            ],
            'no match, first char present' => [
                'abcabc',
                'bd',
                [],
            ],
            'search is case sensitive' => [
                'Hello',
                'hello',
                [],
            ],
        ];
    }

    public function testEndIndexIsExclusive(): void
    {
        $text = 'say hello';
        [$match] = NaiveAlgorithmPatternSearch::run($text, 'hello');

        $this->assertSame('hello', substr($text, $match['start_index'], $match['end_index'] - $match['start_index']));
    }

    public function testPatternLongerThanTextThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs('Pattern bigger then the text');

        NaiveAlgorithmPatternSearch::run('ab', 'abc');
    }

    public function testEmptyTextWithPatternThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs('Text and pattern must not be empty.');

        NaiveAlgorithmPatternSearch::run('', 'a');
    }

    public function testEmptyPatternWithTextThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs('Text and pattern must not be empty.');

        NaiveAlgorithmPatternSearch::run('abc', '');
    }

    public function testEmptyTextAndEmptyPatternThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs('Text and pattern must not be empty.');

        NaiveAlgorithmPatternSearch::run('', '');
    }


    /**
     * Bug: after a mismatch the outer loop jumps past the mismatch position,
     * so a match that starts inside the failed partial match is skipped.
     *
     * @param array<int, array{start_index: int, end_index: int}> $expected
     */
    #[DataProvider('missedOverlapProvider')]
    public function testMatchStartingInsideAFailedPartialMatchIsFound(
        string $text,
        string $pattern,
        array $expected
    ): void {
        $this->assertSame($expected, self::runWithoutWarnings($text, $pattern));
    }

    public static function missedOverlapProvider(): array
    {
        return [
            'AAB / AB' => [
                'AAB',
                'AB',
                [['start_index' => 1, 'end_index' => 3]],
            ],
            'AAAB / AAB' => [
                'AAAB',
                'AAB',
                [['start_index' => 1, 'end_index' => 4]],
            ],
            'ABABC / ABC' => [
                'ABABC',
                'ABC',
                [['start_index' => 2, 'end_index' => 5]],
            ],
        ];
    }

    /**
     * Bug: a partial match at the very end of the text reads
     * $text[$i + $j] past the last offset ("Uninitialized string offset").
     *
     * @param array<int, array{start_index: int, end_index: int}> $expected
     */
    #[DataProvider('trailingPartialMatchProvider')]
    public function testTrailingPartialMatchDoesNotWarn(
        string $text,
        string $pattern,
        array $expected
    ): void {
        $this->assertSame($expected, self::runWithoutWarnings($text, $pattern));
    }

    public static function trailingPartialMatchProvider(): array
    {
        return [
            'AAAAA / AA' => [
                'AAAAA',
                'AA',
                [
                    ['start_index' => 0, 'end_index' => 2],
                    ['start_index' => 1, 'end_index' => 3],
                    ['start_index' => 2, 'end_index' => 4],
                    ['start_index' => 3, 'end_index' => 5],
                ],
            ],
            'text ends with a partial match' => [
                'abcab',
                'abc',
                [['start_index' => 0, 'end_index' => 3]],
            ],
            'text ends with a partial match, no hit' => [
                'xxab',
                'abc',
                [],
            ],
        ];
    }

    /**
     * Runs the search and fails the test if PHP raises any warning/notice.
     */
    private static function runWithoutWarnings(string $text, string $pattern): array
    {
        $errors = [];
        set_error_handler(static function (int $no, string $str) use (&$errors): bool {
            $errors[] = $str;
            return true;
        });
        try {
            $result = NaiveAlgorithmPatternSearch::run($text, $pattern);
        } finally {
            restore_error_handler();
        }

        self::assertSame([], array_values(array_unique($errors)), 'run() raised PHP warnings');

        return $result;
    }
}
