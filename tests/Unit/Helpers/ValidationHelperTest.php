<?php
/**
 * Tests for X4Validation_helper
 *
 * Only covers sanitize() — a pure, stateless method with no DB, session, or
 * HTTP dependency.  Methods like validate(), form(), and no_duplicate() require
 * $_POST / $_SESSION state and are better exercised in integration/feature tests.
 */

use PHPUnit\Framework\TestCase;
use X3CMS\X4Validation_helper;

class ValidationHelperTest extends TestCase
{
    // ------------------------------------------------------------------
    // sanitize() — 'numeric'
    // ------------------------------------------------------------------

    public function testSanitizeNumericReturnsFloat(): void
    {
        $result = X4Validation_helper::sanitize('3.14', 'numeric');
        $this->assertSame(3.14, $result);
    }

    public function testSanitizeNumericIntegerString(): void
    {
        $result = X4Validation_helper::sanitize('42', 'numeric');
        $this->assertSame(42.0, $result);
    }

    public function testSanitizeNumericNonNumericStringReturnsZero(): void
    {
        $result = X4Validation_helper::sanitize('hello', 'numeric');
        $this->assertSame(0.0, $result);
    }

    // ------------------------------------------------------------------
    // sanitize() — 'string'
    // ------------------------------------------------------------------

    public function testSanitizeStringStripsHtmlTags(): void
    {
        $result = X4Validation_helper::sanitize('<p>Hello</p>', 'string');
        $this->assertStringNotContainsString('<p>', $result);
        $this->assertStringContainsString('Hello', $result);
    }

    public function testSanitizeStringEncodesSpecialChars(): void
    {
        $result = X4Validation_helper::sanitize('Tom & Jerry', 'string');
        $this->assertStringContainsString('&amp;', $result);
    }

    public function testSanitizeStringEncodesQuotes(): void
    {
        $result = X4Validation_helper::sanitize("He said \"hi\"", 'string');
        $this->assertStringContainsString('&quot;', $result);
    }

    // ------------------------------------------------------------------
    // sanitize() — 'html'
    // ------------------------------------------------------------------

    public function testSanitizeHtmlEncodesAngleBrackets(): void
    {
        $result = X4Validation_helper::sanitize('<script>alert(1)</script>', 'html');
        $this->assertStringNotContainsString('<script>', $result);
        $this->assertStringContainsString('&lt;', $result);
    }

    public function testSanitizeHtmlEncodesAmpersand(): void
    {
        $result = X4Validation_helper::sanitize('a & b', 'html');
        $this->assertStringContainsString('&amp;', $result);
    }

    // ------------------------------------------------------------------
    // sanitize() — unknown type (passthrough)
    // ------------------------------------------------------------------

    public function testSanitizeUnknownTypeReturnsOriginal(): void
    {
        $input  = '<b>raw</b>';
        $result = X4Validation_helper::sanitize($input, 'unknown_type');
        $this->assertSame($input, $result);
    }

    public function testSanitizeDefaultTypeReturnsOriginal(): void
    {
        $input  = 'plain text';
        $result = X4Validation_helper::sanitize($input, '');
        $this->assertSame($input, $result);
    }
}
