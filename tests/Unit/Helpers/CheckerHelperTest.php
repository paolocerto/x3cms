<?php
/**
 * Tests for X4Checker_helper
 *
 * Focuses on the algorithmic validators that have no network/DB dependency.
 * Tests marked @group network are excluded by default (see phpunit.xml).
 *
 * Test vectors:
 *   isPIVA  — Italian VAT number (11 digits, Luhn-like checksum)
 *   isEAN   — EAN-13 barcode checksum
 *   check_url — URL / tel / mailto scheme validation
 *   isDateTime — date-string format validation
 */

use PHPUnit\Framework\TestCase;
use X3CMS\X4Checker_helper;

class CheckerHelperTest extends TestCase
{
    // ------------------------------------------------------------------
    // isPIVA — Italian VAT number
    //
    // Algorithm (from the source):
    //   even positions (0,2,4,6,8): sum digits
    //   odd  positions (1,3,5,7,9): double each, subtract 9 if > 9, then sum
    //   check digit [10]: (10 - total%10) % 10
    //
    // For "12345678903":
    //   even sum  = 1+3+5+7+9 = 25
    //   odd  sum  = (2*2)+(4*2)+(6*2)+(8*2)+(0*2) = 4+8+12→3+16→7+0 = 22
    //   total = 47  →  check = (10 - 47%10) % 10 = 3  ✓
    // ------------------------------------------------------------------

    public function testIsPivaAcceptsValidNumber(): void
    {
        $this->assertTrue(X4Checker_helper::isPIVA('12345678903'));
    }

    public function testIsPivaRejectsWrongCheckDigit(): void
    {
        // same number but last digit changed from 3 to 0
        $this->assertFalse(X4Checker_helper::isPIVA('12345678900'));
    }

    public function testIsPivaRejectsNonNumeric(): void
    {
        $this->assertFalse(X4Checker_helper::isPIVA('1234567890X'));
    }

    public function testIsPivaRejectsWrongLength(): void
    {
        $this->assertFalse(X4Checker_helper::isPIVA('123456'));
    }

    // ------------------------------------------------------------------
    // isEAN — EAN-13 barcode
    //
    // For "4006381333931":
    //   odd  positions (0,2,4,6,8,10): 4+0+3+1+3+9 = 20
    //   even positions (1,3,5,7,9,11): 0+6+8+3+3+3 = 23  × 3 = 69
    //   total = 89  →  next multiple of 10 = 90  →  check = 1  ✓
    // ------------------------------------------------------------------

    public function testIsEANAcceptsValidBarcode(): void
    {
        $this->assertTrue(X4Checker_helper::isEAN('4006381333931'));
    }

    public function testIsEANRejectsWrongCheckDigit(): void
    {
        // change last digit from 1 to 2
        $this->assertFalse(X4Checker_helper::isEAN('4006381333932'));
    }

    public function testIsEANRejectsWrongLength(): void
    {
        $this->assertFalse(X4Checker_helper::isEAN('400638133393'));   // 12 digits
        $this->assertFalse(X4Checker_helper::isEAN('40063813339310')); // 14 digits
    }

    public function testIsEANRejectsNonNumeric(): void
    {
        $this->assertFalse(X4Checker_helper::isEAN('400638133393X'));
    }

    // ------------------------------------------------------------------
    // check_url()
    // ------------------------------------------------------------------

    public function testCheckUrlAcceptsHttpUrl(): void
    {
        $this->assertTrue(X4Checker_helper::check_url('http://www.example.com'));
    }

    public function testCheckUrlAcceptsHttpsUrl(): void
    {
        $this->assertTrue(X4Checker_helper::check_url('https://www.example.com/path?q=1'));
    }

    public function testCheckUrlAcceptsMailto(): void
    {
        $this->assertTrue(X4Checker_helper::check_url('mailto:test@example.com'));
    }

    public function testCheckUrlRejectsInvalidScheme(): void
    {
        $this->assertFalse(X4Checker_helper::check_url('ftp://files.example.com'));
    }

    public function testCheckUrlRejectsMalformedHttp(): void
    {
        $this->assertFalse(X4Checker_helper::check_url('http://'));
    }

    // ------------------------------------------------------------------
    // isDateTime()
    // ------------------------------------------------------------------

    public function testIsDateTimeAcceptsValidDatetime(): void
    {
        $dt = date('Y-m-d H:i:s'); // current time in the default format
        $this->assertTrue((bool) X4Checker_helper::isDateTime($dt));
    }

    public function testIsDateTimeRejectsGarbage(): void
    {
        $this->assertFalse(X4Checker_helper::isDateTime('not-a-date'));
    }

    public function testIsDateTimeRejectsWrongFormat(): void
    {
        // dd/mm/yyyy is not the default Y-m-d H:i:s format
        $this->assertFalse(X4Checker_helper::isDateTime('31/12/2024 10:00:00'));
    }
}
