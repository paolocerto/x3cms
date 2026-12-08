<?php
/**
 * Tests for X4Text_helper
 *
 * Covers pure-string utility methods that have no DB or HTTP dependency.
 */

use PHPUnit\Framework\TestCase;
use X3CMS\X4Text_helper;

class TextHelperTest extends TestCase
{
    // ------------------------------------------------------------------
    // excerpt()
    // ------------------------------------------------------------------

    public function testExcerptReturnsSameStringWhenShorterThanMax(): void
    {
        $str = 'Hello world';
        $this->assertSame($str, X4Text_helper::excerpt($str, 100));
    }

    public function testExcerptReturnsSameStringWhenExactlyMax(): void
    {
        $str = 'Hello';
        $this->assertSame($str, X4Text_helper::excerpt($str, 5));
    }

    public function testExcerptTruncatesLongStringWithEllipsis(): void
    {
        $str = 'The quick brown fox jumps over the lazy dog';
        $result = X4Text_helper::excerpt($str, 15);
        $this->assertStringEndsWith('...', $result);
        $this->assertLessThanOrEqual(strlen($str), strlen($result));
    }

    public function testExcerptDoesNotCutInMiddleOfWord(): void
    {
        $str = 'The quick brown fox';
        $result = X4Text_helper::excerpt($str, 10);
        $this->assertStringEndsWith('...', $result);

        // Every word that appears in the result must be a complete word from the original —
        // no partial cuts like 'brow' or 'qui'.
        $withoutEllipsis = str_replace('...', '', $result);
        $originalWords   = explode(' ', $str);
        foreach (array_filter(explode(' ', trim($withoutEllipsis))) as $word) {
            $this->assertContains(
                $word,
                $originalWords,
                "Excerpt contains partial word: '$word'"
            );
        }
    }

    // ------------------------------------------------------------------
    // br2nl()
    // ------------------------------------------------------------------

    public function testBr2nlConvertsAllBrVariants(): void
    {
        $input = "line1<br>line2<br/>line3<br />line4";
        $result = X4Text_helper::br2nl($input);
        $this->assertSame("line1\nline2\nline3\nline4", $result);
    }

    // ------------------------------------------------------------------
    // str_replace_first()
    // ------------------------------------------------------------------

    public function testStrReplaceFirstReplacesOnlyFirstOccurrence(): void
    {
        $result = X4Text_helper::str_replace_first('a', 'X', 'banana');
        $this->assertSame('bXnana', $result);
    }

    public function testStrReplaceFirstDoesNothingWhenNotFound(): void
    {
        $result = X4Text_helper::str_replace_first('z', 'X', 'banana');
        $this->assertSame('banana', $result);
    }

    // ------------------------------------------------------------------
    // empty_tags()
    // ------------------------------------------------------------------

    public function testEmptyTagsRemovesParagraphWithOnlyNbsp(): void
    {
        $html   = '<p>&nbsp;</p>';
        $result = X4Text_helper::empty_tags($html);
        $this->assertSame('', trim($result));
    }

    public function testEmptyTagsKeepsNonEmptyParagraph(): void
    {
        $html   = '<p>Hello</p>';
        $result = X4Text_helper::empty_tags($html);
        $this->assertStringContainsString('Hello', $result);
    }

    // ------------------------------------------------------------------
    // empty_rows()
    // ------------------------------------------------------------------

    public function testEmptyRowsRemovesBlankLines(): void
    {
        $str    = "line1\n\nline2\n\n\nline3";
        $result = X4Text_helper::empty_rows($str);
        $this->assertSame("line1\nline2\nline3", $result);
    }

    // ------------------------------------------------------------------
    // collapse_white_space()
    // ------------------------------------------------------------------

    public function testCollapseWhiteSpaceReducesMultipleSpaces(): void
    {
        $result = X4Text_helper::collapse_white_space('hello   world   foo');
        $this->assertSame('hello world foo', $result);
    }

    public function testCollapseWhiteSpaceConvertsTabs(): void
    {
        $result = X4Text_helper::collapse_white_space("hello\tworld");
        $this->assertSame('hello world', $result);
    }

    // ------------------------------------------------------------------
    // clean_text()
    // ------------------------------------------------------------------

    public function testCleanTextStripsTagsAndCollapseSpaces(): void
    {
        $html   = '<p>Hello   <strong>World</strong></p>';
        $result = X4Text_helper::clean_text($html);
        $this->assertSame('Hello World', $result);
    }

    // ------------------------------------------------------------------
    // random_string()
    // ------------------------------------------------------------------

    public function testRandomStringReturnsCorrectLength(): void
    {
        $result = X4Text_helper::random_string(8, 'chars');
        $this->assertSame(8, strlen($result));
    }

    public function testRandomStringUsesOnlyAllowedChars(): void
    {
        $allowed = array_merge(X4Text_helper::$chars);
        $result  = X4Text_helper::random_string(20, 'chars');
        foreach (str_split($result) as $char) {
            $this->assertContains($char, $allowed, "Unexpected character: $char");
        }
    }

    // ------------------------------------------------------------------
    // random_password()
    // ------------------------------------------------------------------

    public function testRandomPasswordHasCorrectTotalLength(): void
    {
        $result = X4Text_helper::random_password(6, 2);
        $this->assertSame(8, strlen($result));
    }

    // ------------------------------------------------------------------
    // diff() / htmlDiff()
    // ------------------------------------------------------------------

    public function testDiffDetectsNoDifference(): void
    {
        $words = ['the', 'cat', 'sat'];
        $result = X4Text_helper::diff($words, $words);
        // identical arrays → no deletions or insertions anywhere in the result
        foreach ($result as $item) {
            if (is_array($item)) {
                $this->assertEmpty($item['d'] ?? [], 'Expected no deletions for identical arrays');
                $this->assertEmpty($item['i'] ?? [], 'Expected no insertions for identical arrays');
            }
        }
    }

    public function testDiffDetectsInsertion(): void
    {
        $old = ['the', 'cat'];
        $new = ['the', 'big', 'cat'];
        $result = X4Text_helper::diff($old, $new);
        $flat   = json_encode($result);
        $this->assertStringContainsString('big', $flat);
    }

    // ------------------------------------------------------------------
    // replace_markers()
    // ------------------------------------------------------------------

    public function testReplaceMarkersFindsMarkerNames(): void
    {
        $str    = 'Hello XXXfirstnameXXX, you are XXXageXXX years old.';
        $result = X4Text_helper::replace_markers($str, '__SLOT__');
        $this->assertContains('firstname', $result['markers']);
        $this->assertContains('age',       $result['markers']);
    }

    public function testReplaceMarkersSubstitutesReplacer(): void
    {
        $str    = 'Value: XXXvalXXX';
        $result = X4Text_helper::replace_markers($str, '[INPUT]');
        $this->assertStringContainsString('[INPUT]', $result['html']);
        $this->assertStringNotContainsString('XXX', $result['html']);
    }
}
