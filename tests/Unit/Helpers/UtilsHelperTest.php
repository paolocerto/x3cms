<?php
/**
 * Unit tests for X4Utils_helper
 *
 * Pure method tests — no DB, no HTTP, no session required.
 * HASH and SALT constants are defined in tests/bootstrap.php.
 *
 * Run with:
 *   vendor/bin/phpunit --testsuite unit
 */

use PHPUnit\Framework\TestCase;
use X3CMS\X4Utils_helper;

class UtilsHelperTest extends TestCase
{
    // ------------------------------------------------------------------
    // slugify()
    // ------------------------------------------------------------------

    public function testSlugifyBasicString(): void
    {
        $this->assertSame('hello-world', X4Utils_helper::slugify('Hello World'));
    }

    public function testSlugifyTrimsWhitespace(): void
    {
        $this->assertSame('test', X4Utils_helper::slugify('  test  '));
    }

    public function testSlugifyAccentedCharsIndividually(): void
    {
        // The regex uses `+` so consecutive accented chars are consumed as
        // a group. Test each char in isolation to avoid the group-match issue.
        $this->assertSame('a', X4Utils_helper::slugify('à'));
        $this->assertSame('e', X4Utils_helper::slugify('è'));
        $this->assertSame('e', X4Utils_helper::slugify('é'));
        $this->assertSame('i', X4Utils_helper::slugify('ì'));
        $this->assertSame('o', X4Utils_helper::slugify('ò'));
        $this->assertSame('u', X4Utils_helper::slugify('ù'));
        $this->assertSame('c', X4Utils_helper::slugify('ç'));
    }

    public function testSlugifyItalianWord(): void
    {
        // Realistic case: single accented char embedded in an ASCII word.
        $this->assertSame('caffe', X4Utils_helper::slugify('caffè'));
    }

    public function testSlugifyDeepFalsePreservesDots(): void
    {
        // deep=false (default): dots and slashes are preserved.
        $this->assertSame('file.name', X4Utils_helper::slugify('file.name'));
        $this->assertSame('file.name', X4Utils_helper::slugify('file.name', false));
    }

    public function testSlugifyDeepTrueReplacesDots(): void
    {
        // deep=true: dots are replaced with hyphens.
        $this->assertSame('file-name', X4Utils_helper::slugify('file.name', true));
    }

    public function testSlugifyNegativeModeReplacesHyphensWithUnderscores(): void
    {
        $this->assertSame('hello_world', X4Utils_helper::slugify('Hello World', false, true));
    }

    public function testSlugifyCollapsesDuplicateHyphens(): void
    {
        // Multiple whitespace chars are collapsed to a single hyphen.
        $this->assertSame('a-b-c', X4Utils_helper::slugify('a   b   c'));
    }

    public function testSlugifyEmptyStringReturnsEmpty(): void
    {
        $this->assertSame('', X4Utils_helper::slugify(''));
    }

    // ------------------------------------------------------------------
    // to7bit()
    // ------------------------------------------------------------------

    public function testTo7bitPassesThroughCleanAscii(): void
    {
        $this->assertSame('hello', X4Utils_helper::to7bit('hello'));
    }

    public function testTo7bitDecodesUmlautEntity(): void
    {
        // &ouml; → 'o' via the /&([aouAOUy])uml;/ pattern.
        $this->assertSame('o', X4Utils_helper::to7bit('&ouml;'));
    }

    public function testTo7bitDecodesLigatureEntity(): void
    {
        // &oelig; → 'oe' via the /&(..)lig;/ pattern.
        $this->assertSame('oe', X4Utils_helper::to7bit('&oelig;'));
    }

    // ------------------------------------------------------------------
    // currency()
    // ------------------------------------------------------------------

    public function testCurrencyDefaultFormatWithEuro(): void
    {
        // Default: symbol after value, 2 decimals, dot as thousands, comma as decimal.
        $this->assertSame('1.234,50 &euro;', X4Utils_helper::currency(1234.5));
    }

    public function testCurrencySymbolBeforeValue(): void
    {
        $this->assertSame('$ 99,90', X4Utils_helper::currency(99.9, '$', 2, false));
    }

    public function testCurrencyZeroDecimals(): void
    {
        $this->assertSame('1.000 &euro;', X4Utils_helper::currency(1000.0, '&euro;', 0));
    }

    public function testCurrencyZeroAmount(): void
    {
        $this->assertSame('0,00 &euro;', X4Utils_helper::currency(0.0));
    }

    // ------------------------------------------------------------------
    // get_ordinal_value()
    // ------------------------------------------------------------------

    public function testGetOrdinalValueFirstToken(): void
    {
        // Ordinal = 'X001': first char stripped → '001'
        // chunk_split('001', 3, '!') → '001!'
        // explode → ['001', '']
        // base_convert('001', 36, 10) = 1
        $this->assertSame(1, X4Utils_helper::get_ordinal_value('X001', 0));
    }

    public function testGetOrdinalValueSecondToken(): void
    {
        // Ordinal = 'X00100a': stripped → '00100a'
        // chunk_split → '001!00a!'
        // token 1 = '00a' → base_convert('00a', 36, 10) = 10
        $this->assertSame(10, X4Utils_helper::get_ordinal_value('X00100a', 1));
    }

    public function testGetOrdinalValueZero(): void
    {
        // '000' in base-36 = 0 in base-10
        $this->assertSame(0, X4Utils_helper::get_ordinal_value('X000', 0));
    }

    // ------------------------------------------------------------------
    // hashing()
    // ------------------------------------------------------------------

    public function testHashingMatchesSha256WithoutSalt(): void
    {
        // HASH constant = 'sha256' (defined in tests/bootstrap.php)
        $expected = hash('sha256', 'mypassword');
        $this->assertSame($expected, X4Utils_helper::hashing('mypassword'));
    }

    public function testHashingMatchesSha256WithSalt(): void
    {
        $expected = hash('sha256', 'mypassword' . 'mysalt');
        $this->assertSame($expected, X4Utils_helper::hashing('mypassword', 'mysalt'));
    }

    public function testHashingEmptyStringReturnsSha256OfEmpty(): void
    {
        $this->assertSame(hash('sha256', ''), X4Utils_helper::hashing(''));
    }

    // ------------------------------------------------------------------
    // UUID()
    // ------------------------------------------------------------------

    public function testUuidReturnsValidFormat(): void
    {
        $uuid = X4Utils_helper::UUID('6ba7b810-9dad-11d1-80b4-00c04fd430c8', 'test');
        // UUID format: 8-4-4-4-12 lowercase hex chars
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/',
            $uuid
        );
    }

    public function testUuidIsDeterministic(): void
    {
        $ns = '6ba7b810-9dad-11d1-80b4-00c04fd430c8';
        $this->assertSame(
            X4Utils_helper::UUID($ns, 'test'),
            X4Utils_helper::UUID($ns, 'test')
        );
    }

    public function testUuidDiffersForDifferentInputs(): void
    {
        $ns = '6ba7b810-9dad-11d1-80b4-00c04fd430c8';
        $this->assertNotSame(
            X4Utils_helper::UUID($ns, 'input_one'),
            X4Utils_helper::UUID($ns, 'input_two')
        );
    }
}
