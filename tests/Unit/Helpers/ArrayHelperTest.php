<?php
/**
 * Tests for X4Array_helper
 *
 * Covers array conversion, indexing, and search utilities.
 */

use PHPUnit\Framework\TestCase;
use X3CMS\X4Array_helper;

class ArrayHelperTest extends TestCase
{
    // ------------------------------------------------------------------
    // array2obj() / obj2array()
    // ------------------------------------------------------------------

    public function testArray2objCreatesObjOpt2Instances(): void
    {
        $input  = [['value' => 1, 'option' => 'One'], ['value' => 2, 'option' => 'Two']];
        $result = X4Array_helper::array2obj($input, 'value', 'option');

        $this->assertCount(2, $result);
        $this->assertInstanceOf(Obj_opt2::class, $result[0]);
        $this->assertSame('1', $result[0]->value);
        $this->assertSame('One', $result[0]->option);
    }

    public function testObj2arrayConvertsToAssociative(): void
    {
        $objs = [
            (object)['id' => 10, 'name' => 'Alice'],
            (object)['id' => 20, 'name' => 'Bob'],
        ];
        $result = X4Array_helper::obj2array($objs, 'id', 'name');
        $this->assertSame(['10' => 'Alice', '20' => 'Bob'], $result);
    }

    public function testObj2arrayWithEmptyKeyReturnsSequential(): void
    {
        $objs = [
            (object)['id' => 1, 'name' => 'Alice'],
            (object)['id' => 2, 'name' => 'Bob'],
        ];
        $result = X4Array_helper::obj2array($objs, '', 'name');
        $this->assertSame(['Alice', 'Bob'], $result);
    }

    // ------------------------------------------------------------------
    // str2array() / array2str()
    // ------------------------------------------------------------------

    public function testStr2arrayParsesKeyValuePairs(): void
    {
        $str    = 'color|red§size|large';
        $result = X4Array_helper::str2array($str);
        $this->assertSame('red',   $result['color']);
        $this->assertSame('large', $result['size']);
    }

    public function testArray2strRoundTripsWithStr2array(): void
    {
        $original = ['color' => 'red', 'size' => 'large'];
        $str      = X4Array_helper::array2str($original);
        $restored = X4Array_helper::str2array($str);
        $this->assertSame('red',   $restored['color']);
        $this->assertSame('large', $restored['size']);
    }

    // ------------------------------------------------------------------
    // indicize()
    // ------------------------------------------------------------------

    public function testIndicizeReindexesByField(): void
    {
        $rows = [
            (object)['id' => 5, 'name' => 'Apple'],
            (object)['id' => 9, 'name' => 'Banana'],
        ];
        $result = X4Array_helper::indicize($rows, 'id');
        $this->assertArrayHasKey(5, $result);
        $this->assertArrayHasKey(9, $result);
        $this->assertSame('Apple',  $result[5]->name);
        $this->assertSame('Banana', $result[9]->name);
    }

    public function testIndicizeReturnsEmptyArrayForEmptyInput(): void
    {
        $this->assertSame([], X4Array_helper::indicize([], 'id'));
    }

    // ------------------------------------------------------------------
    // extractize()
    // ------------------------------------------------------------------

    public function testExtractizeReturnsFieldValues(): void
    {
        $rows = [
            (object)['id' => 1, 'lang' => 'en'],
            (object)['id' => 2, 'lang' => 'it'],
        ];
        $result = X4Array_helper::extractize($rows, 'lang');
        $this->assertSame(['en', 'it'], $result);
    }

    public function testExtractizeReplacesNullWithMinusOne(): void
    {
        $rows = [(object)['id' => null]];
        $result = X4Array_helper::extractize($rows, 'id');
        $this->assertSame([-1], $result);
    }

    // ------------------------------------------------------------------
    // countLessOrEqual()
    // ------------------------------------------------------------------

    public function testCountLessOrEqualBasicCases(): void
    {
        $arr = [1.0, 2.5, 3.0, 4.5, 5.0];

        $this->assertSame(0, X4Array_helper::countLessOrEqual($arr, 0.5));  // none
        $this->assertSame(1, X4Array_helper::countLessOrEqual($arr, 1.0));  // just 1.0
        $this->assertSame(3, X4Array_helper::countLessOrEqual($arr, 3.0));  // 1, 2.5, 3
        $this->assertSame(5, X4Array_helper::countLessOrEqual($arr, 9.0));  // all
    }

    // ------------------------------------------------------------------
    // array_count()
    // ------------------------------------------------------------------

    public function testArrayCountSummarisesOccurrences(): void
    {
        $input  = ['red', 'blue', 'red', 'green', 'blue', 'red'];
        $result = X4Array_helper::array_count($input);

        // Values are formatted as "label (n)"
        $this->assertStringContainsString('red (3)',   implode(' ', $result));
        $this->assertStringContainsString('blue (2)',  implode(' ', $result));
        $this->assertStringContainsString('green (1)', implode(' ', $result));
    }

    // ------------------------------------------------------------------
    // simplearray2obj()
    // ------------------------------------------------------------------

    public function testSimplearray2objSetsValueAndOption(): void
    {
        $result = X4Array_helper::simplearray2obj(['cat', 'dog']);
        $this->assertCount(2, $result);
        $this->assertSame('cat', $result[0]->value);
        $this->assertSame('cat', $result[0]->option);
    }
}
