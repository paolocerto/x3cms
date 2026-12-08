<?php
/**
 * Tests for X4Time_helper
 *
 * Covers pure arithmetic and string-manipulation methods that have no DB,
 * HTTP, or i18n-constant dependency.  Methods that require language constants
 * (months_array, week_array) or a live date comparison (age, last_monday)
 * are intentionally omitted here.
 */

use PHPUnit\Framework\TestCase;
use X3CMS\X4Time_helper;

class TimeHelperTest extends TestCase
{
    // ------------------------------------------------------------------
    // days_in_month()
    // ------------------------------------------------------------------

    public function testDaysInMonthJanuary(): void
    {
        $this->assertSame(31, X4Time_helper::days_in_month(1, 2024));
    }

    public function testDaysInMonthApril(): void
    {
        $this->assertSame(30, X4Time_helper::days_in_month(4, 2024));
    }

    public function testDaysInMonthFebruaryLeapYear(): void
    {
        $this->assertSame(29, X4Time_helper::days_in_month(2, 2024));
    }

    public function testDaysInMonthFebruaryNonLeapYear(): void
    {
        $this->assertSame(28, X4Time_helper::days_in_month(2, 2023));
    }

    public function testDaysInMonthFebruaryCenturyNonLeap(): void
    {
        // 1900 is divisible by 100 but not 400 → not a leap year
        $this->assertSame(28, X4Time_helper::days_in_month(2, 1900));
    }

    public function testDaysInMonthFebruary400YearLeap(): void
    {
        // 2000 is divisible by 400 → leap year
        $this->assertSame(29, X4Time_helper::days_in_month(2, 2000));
    }

    // ------------------------------------------------------------------
    // no_seconds()
    // ------------------------------------------------------------------

    public function testNoSecondsStripsSeconds(): void
    {
        $this->assertSame('10:30', X4Time_helper::no_seconds('10:30:45'));
    }

    public function testNoSecondsWithZeroSeconds(): void
    {
        $this->assertSame('08:00', X4Time_helper::no_seconds('08:00:00'));
    }

    // ------------------------------------------------------------------
    // time2sec()
    // ------------------------------------------------------------------

    public function testTime2SecOneHour(): void
    {
        $this->assertSame(3600, X4Time_helper::time2sec('01:00:00'));
    }

    public function testTime2SecOneHourThirtyMinutes(): void
    {
        $this->assertSame(5400, X4Time_helper::time2sec('01:30:00'));
    }

    public function testTime2SecSecondsOnly(): void
    {
        $this->assertSame(45, X4Time_helper::time2sec('00:00:45'));
    }

    public function testTime2SecZero(): void
    {
        $this->assertSame(0, X4Time_helper::time2sec('00:00:00'));
    }

    // ------------------------------------------------------------------
    // sec2time()
    // ------------------------------------------------------------------

    public function testSec2TimeExactHour(): void
    {
        $this->assertSame('01:00:00', X4Time_helper::sec2time(3600));
    }

    public function testSec2TimeHoursMinutesSeconds(): void
    {
        $this->assertSame('01:01:01', X4Time_helper::sec2time(3661));
    }

    public function testSec2TimeSmallValue(): void
    {
        $this->assertSame('00:01:30', X4Time_helper::sec2time(90));
    }

    // ------------------------------------------------------------------
    // minute2time()
    // ------------------------------------------------------------------

    public function testMinute2TimeZero(): void
    {
        $this->assertSame('00:00:00', X4Time_helper::minute2time(0));
    }

    public function testMinute2TimeNinetyMinutes(): void
    {
        $this->assertSame('01:30:00', X4Time_helper::minute2time(90));
    }

    public function testMinute2TimeExactHour(): void
    {
        $this->assertSame('01:00:00', X4Time_helper::minute2time(60));
    }

    // ------------------------------------------------------------------
    // time2minutes()
    // ------------------------------------------------------------------

    public function testTime2MinutesOneHourThirty(): void
    {
        // 1 hour = 60 minutes + 30 minutes = 90
        $this->assertSame(90, X4Time_helper::time2minutes('01:30:00'));
    }

    public function testTime2MinutesRoundsUpSeconds(): void
    {
        // 46 seconds > 45 → rounds up to 1 extra minute
        $this->assertSame(91, X4Time_helper::time2minutes('01:30:46'));
    }

    public function testTime2MinutesNoHours(): void
    {
        $this->assertSame(45, X4Time_helper::time2minutes('00:45:00'));
    }

    // ------------------------------------------------------------------
    // sum_time()
    // ------------------------------------------------------------------

    public function testSumTimeNoCarry(): void
    {
        // 00:10:00 + 00:05:00 = 0 hours, 15 minutes, 0 seconds
        $result = X4Time_helper::sum_time('00:10:00', '00:05:00');
        // The function returns unpadded "H:M:S"
        $this->assertSame('0:15:0', $result);
    }

    public function testSumTimeMinuteCarry(): void
    {
        // 00:50:00 + 00:20:00 = 1 hour, 10 minutes, 0 seconds
        $result = X4Time_helper::sum_time('00:50:00', '00:20:00');
        $this->assertSame('1:10:0', $result);
    }

    public function testSumTimeWithMod(): void
    {
        // With $mod = 24 the hours wrap at 24
        $result = X4Time_helper::sum_time('23:00:00', '02:00:00', 24);
        $this->assertSame('1:0:0', $result);
    }

    // ------------------------------------------------------------------
    // time2money()
    // ------------------------------------------------------------------

    public function testTime2MoneyOneHour(): void
    {
        // 1 hour × 100 €/h = 100.00
        $this->assertSame('100.00', X4Time_helper::time2money('01:00:00', 100.0));
    }

    public function testTime2MoneyHalfHour(): void
    {
        // 0 h + 30 min × (100/60) ≈ 50.00
        $this->assertSame('50.00', X4Time_helper::time2money('00:30:00', 100.0));
    }

    // ------------------------------------------------------------------
    // format()
    // ------------------------------------------------------------------

    public function testFormatDateOnly(): void
    {
        $this->assertSame('15/01/2024', X4Time_helper::format('2024-01-15', 'd/m/Y'));
    }

    public function testFormatDateTime(): void
    {
        $this->assertSame('2024-01-15 08:30', X4Time_helper::format('2024-01-15 08:30:00', 'Y-m-d H:i'));
    }

    // ------------------------------------------------------------------
    // reformat()
    // ------------------------------------------------------------------

    public function testReformatMysqlToItalian(): void
    {
        $this->assertSame('15/01/2024', X4Time_helper::reformat('2024-01-15', 'Y-m-d', 'd/m/Y'));
    }

    public function testReformatItalianToMysql(): void
    {
        $this->assertSame('2024-01-15', X4Time_helper::reformat('15/01/2024', 'd/m/Y', 'Y-m-d'));
    }
}
