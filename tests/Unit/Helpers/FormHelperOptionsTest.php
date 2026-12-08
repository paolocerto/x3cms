<?php
/**
 * Security regression tests for X4Form_helper::get_options() — the match block
 * that replaced eval() in Phase B.
 *
 * The eval() previously executed strings like "$fval > $cval" at runtime.
 * The match() block must produce exactly the same disable/enable decisions
 * for all six comparison operators across numeric and string operands.
 *
 * Also covers the NOT_SELECTED special case.
 *
 * @group unit
 */

require_once PATH . 'system/helpers/X4Form_helper.php';

use PHPUnit\Framework\TestCase;
use X3CMS\X4Form_helper;

class FormHelperOptionsTest extends TestCase
{
    // -------------------------------------------------------------------------
    // Helper: build a minimal options array and call get_options()
    //
    // Each $option object has:
    //   id    — used as the <option> value
    //   label — used as the <option> display text
    //   field — the field inspected by the disabled rule
    //
    // $disabled = [$field_name, $operator, $compare_value]
    // Returns the rendered HTML string.
    // -------------------------------------------------------------------------

    private function render(
        array  $rows,
        array  $disabled,
        mixed  $selected = ''
    ): string {
        return X4Form_helper::get_options(
            $rows,
            'id',       // value field
            'label',    // display field
            $selected,
            null,       // no empty option
            $disabled
        );
    }

    private function row(int $id, string $label, mixed $fieldValue): object
    {
        $o = new stdClass();
        $o->id    = $id;
        $o->label = $label;
        $o->val   = $fieldValue;
        return $o;
    }

    // =========================================================================
    // Default operator '==' (match default branch)
    // =========================================================================

    public function testDefaultOperatorEqualsDisablesMatchingOption(): void
    {
        $rows = [$this->row(1, 'Alpha', '5'), $this->row(2, 'Beta', '9')];
        $html = $this->render($rows, ['val', '==', '5']);

        $this->assertStringContainsString('disabled', $html, "Option with val==5 must be disabled");
        // Count disabled occurrences — only one option should be disabled
        $this->assertSame(1, substr_count($html, 'disabled'));
    }

    public function testDefaultOperatorDoesNotDisableNonMatchingOption(): void
    {
        $rows = [$this->row(1, 'Alpha', '5'), $this->row(2, 'Beta', '9')];
        $html = $this->render($rows, ['val', '==', '99']);

        $this->assertStringNotContainsString('disabled', $html, "No option must be disabled when none match");
    }

    // =========================================================================
    // Operator '!='
    // =========================================================================

    public function testNotEqualsDisablesOptionsThatDiffer(): void
    {
        $rows = [$this->row(1, 'Alpha', '5'), $this->row(2, 'Beta', '5')];
        // != '9' → both have val '5' which != '9', so both should be disabled
        $html = $this->render($rows, ['val', '!=', '9']);

        $this->assertSame(2, substr_count($html, 'disabled'));
    }

    public function testNotEqualsDoesNotDisableMatchingOption(): void
    {
        $rows = [$this->row(1, 'Alpha', '5')];
        // != '5' is false for val='5', so it must NOT be disabled
        $html = $this->render($rows, ['val', '!=', '5']);

        $this->assertStringNotContainsString('disabled', $html);
    }

    // =========================================================================
    // Operator '>'
    // =========================================================================

    public function testGreaterThanDisablesOptionAboveThreshold(): void
    {
        $rows = [$this->row(1, 'Low', '3'), $this->row(2, 'High', '10')];
        // > '5' → only 'High' (10) is disabled
        $html = $this->render($rows, ['val', '>', '5']);

        $this->assertSame(1, substr_count($html, 'disabled'));
    }

    public function testGreaterThanDoesNotDisableEqualValue(): void
    {
        $rows = [$this->row(1, 'Equal', '5')];
        $html = $this->render($rows, ['val', '>', '5']);

        $this->assertStringNotContainsString('disabled', $html, "> must not disable equal value");
    }

    // =========================================================================
    // Operator '>='
    // =========================================================================

    public function testGreaterThanOrEqualDisablesEqualValue(): void
    {
        $rows = [$this->row(1, 'Equal', '5')];
        $html = $this->render($rows, ['val', '>=', '5']);

        $this->assertStringContainsString('disabled', $html, ">= must disable equal value");
    }

    public function testGreaterThanOrEqualDisablesHigherValue(): void
    {
        $rows = [$this->row(1, 'High', '7')];
        $html = $this->render($rows, ['val', '>=', '5']);

        $this->assertStringContainsString('disabled', $html);
    }

    public function testGreaterThanOrEqualDoesNotDisableLowerValue(): void
    {
        $rows = [$this->row(1, 'Low', '3')];
        $html = $this->render($rows, ['val', '>=', '5']);

        $this->assertStringNotContainsString('disabled', $html);
    }

    // =========================================================================
    // Operator '<'
    // =========================================================================

    public function testLessThanDisablesOptionBelowThreshold(): void
    {
        $rows = [$this->row(1, 'Low', '2'), $this->row(2, 'High', '8')];
        $html = $this->render($rows, ['val', '<', '5']);

        $this->assertSame(1, substr_count($html, 'disabled'));
    }

    public function testLessThanDoesNotDisableEqualValue(): void
    {
        $rows = [$this->row(1, 'Equal', '5')];
        $html = $this->render($rows, ['val', '<', '5']);

        $this->assertStringNotContainsString('disabled', $html, "< must not disable equal value");
    }

    // =========================================================================
    // Operator '<='
    // =========================================================================

    public function testLessThanOrEqualDisablesEqualValue(): void
    {
        $rows = [$this->row(1, 'Equal', '5')];
        $html = $this->render($rows, ['val', '<=', '5']);

        $this->assertStringContainsString('disabled', $html, "<= must disable equal value");
    }

    public function testLessThanOrEqualDisablesLowerValue(): void
    {
        $rows = [$this->row(1, 'Low', '2')];
        $html = $this->render($rows, ['val', '<=', '5']);

        $this->assertStringContainsString('disabled', $html);
    }

    public function testLessThanOrEqualDoesNotDisableHigherValue(): void
    {
        $rows = [$this->row(1, 'High', '9')];
        $html = $this->render($rows, ['val', '<=', '5']);

        $this->assertStringNotContainsString('disabled', $html);
    }

    // =========================================================================
    // Numeric string coercion — PHP compares '10' > '9' as strings but
    // the match block casts both sides to string, so numeric ordering is preserved
    // for PHP's loose comparison rules (same as the old eval behaviour).
    // =========================================================================

    public function testNumericStringComparisonPreservesPhpLooseSemantics(): void
    {
        // PHP compares two numeric-looking strings numerically (not lexicographically).
        // '10' > '9' → 10 > 9 → true (same result the old eval() produced).
        $rows = [$this->row(1, 'Ten', '10')];
        $html = $this->render($rows, ['val', '>', '9']);

        // Numeric string '10' > '9' is true → option must be disabled
        $this->assertStringContainsString(
            'disabled',
            $html,
            "Numeric string comparison: '10' > '9' is true — option must be disabled (same as original eval behaviour)"
        );
    }

    // =========================================================================
    // NOT_SELECTED special case — all non-selected options are disabled
    // =========================================================================

    public function testNotSelectedDisablesAllUnselectedOptions(): void
    {
        $rows = [
            $this->row(1, 'Alpha', 'a'),
            $this->row(2, 'Beta',  'b'),
            $this->row(3, 'Gamma', 'c'),
        ];

        // selected = 2, so options 1 and 3 should be disabled
        $html = $this->render($rows, ['NOT_SELECTED'], 2);

        $this->assertSame(2, substr_count($html, 'disabled'), 'All non-selected options must be disabled');
    }

    public function testNotSelectedDoesNotDisableSelectedOption(): void
    {
        $rows = [$this->row(1, 'Alpha', 'a'), $this->row(2, 'Beta', 'b')];

        $html = $this->render($rows, ['NOT_SELECTED'], 1);

        // option 1 is selected (so it has 'selected="selected"') and must NOT have 'disabled'
        $this->assertStringContainsString('selected="selected"', $html);
        $this->assertSame(1, substr_count($html, 'disabled'), 'Only the non-selected option must be disabled');
    }

    // =========================================================================
    // No disabled rule — all options rendered normally
    // =========================================================================

    public function testEmptyDisabledArrayDisablesNothing(): void
    {
        $rows = [$this->row(1, 'Alpha', 'a'), $this->row(2, 'Beta', 'b')];
        $html = $this->render($rows, ['']);

        $this->assertStringNotContainsString('disabled', $html, 'Empty disabled rule must not disable any option');
    }
}
