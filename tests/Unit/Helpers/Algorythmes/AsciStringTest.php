<?php

namespace Tests\Unit\Helpers\Algorythmes;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Zack\PhpDsAlgo\Helpers\Algorythmes\AsciString;

class AsciStringTest extends TestCase
{
    public function testGetAsciiCodesContainsExactlyTheLowercaseAlphabet(): void
    {
        $this->assertSame(range('a', 'z'), array_keys(AsciString::getAsciiCodes()));
    }

    public function testGetAsciiCodesMatchesPhpOrd(): void
    {
        foreach (AsciString::getAsciiCodes() as $character => $code) {
            $this->assertSame(ord($character), $code, "Wrong code for '$character'");
        }
    }

    public function testGetAsciiCodesRangeIsFrom97To122(): void
    {
        $this->assertSame(range(97, 122), array_values(AsciString::getAsciiCodes()));
    }

    #[DataProvider('lowercaseProvider')]
    public function testGetAsciiCodeForLowercaseLetter(string $character, int $expected): void
    {
        $this->assertSame($expected, AsciString::getAsciiCode($character));
    }

    public static function lowercaseProvider(): array
    {
        return [
            'first letter' => ['a', 97],
            'middle letter' => ['m', 109],
            'last letter' => ['z', 122],
        ];
    }

    #[DataProvider('unknownCharacterProvider')]
    public function testGetAsciiCodeReturnsNullForCharactersOutsideAToZ(string $character): void
    {
        $this->assertNull(AsciString::getAsciiCode($character));
    }

    public static function unknownCharacterProvider(): array
    {
        return [
            'uppercase letter' => ['A'],
            'last uppercase letter' => ['Z'],
            'digit' => ['1'],
            'space' => [' '],
            'punctuation' => ['!'],
            'character just before a' => ['`'],
            'character just after z' => ['{'],
            'empty string' => [''],
            'multi-character string' => ['ab'],
            'multibyte character' => ['é'],
            'single byte of a multibyte character' => ["\xC3"],
            'null byte' => ["\0"],
        ];
    }
}
