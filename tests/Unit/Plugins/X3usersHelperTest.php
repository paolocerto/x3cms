<?php
/**
 * Unit tests for X3users_helper::camouflage().
 *
 * Verifies:
 *   - Encode produces the expected obfuscated integer
 *   - Decode is the exact inverse of encode (round-trip)
 *   - The formula is id*777 - 105 / inverse is (encoded+105)/777
 *   - Edge cases: id=1, a typical mid-range id, a large id
 *
 * Also documents the inconsistency between X3users_helper::camouflage()
 * (correct) and the plugin's private camouflage() method (decode had
 * missing parentheses — fixed as bug #39).
 *
 * @group unit
 */

require_once PATH . 'plugins/x3users/helper/X3users_helper.php';

use PHPUnit\Framework\TestCase;
use X3CMS\X3users_helper;

class X3usersHelperTest extends TestCase
{
    // -------------------------------------------------------------------------
    // Encode
    // -------------------------------------------------------------------------

    /**
     * @dataProvider idProvider
     */
    public function testEncodeProducesExpectedValue(int $id, int $expectedEncoded): void
    {
        $this->assertSame($expectedEncoded, X3users_helper::camouflage($id, true));
    }

    public static function idProvider(): array
    {
        // encoded = id * 777 - 105
        return [
            'id=1'    => [1,    1 * 777 - 105],    //  672
            'id=10'   => [10,   10 * 777 - 105],   // 7665
            'id=100'  => [100,  100 * 777 - 105],  // 77595
            'id=1000' => [1000, 1000 * 777 - 105], // 776895
        ];
    }

    // -------------------------------------------------------------------------
    // Decode
    // -------------------------------------------------------------------------

    /**
     * @dataProvider idProvider
     */
    public function testDecodeIsInverseOfEncode(int $id): void
    {
        $encoded = X3users_helper::camouflage($id, true);
        $decoded = X3users_helper::camouflage($encoded, false);

        $this->assertSame($id, $decoded, "Round-trip failed for id=$id: encoded=$encoded, decoded=$decoded");
    }

    // -------------------------------------------------------------------------
    // Formula: (encoded + 105) / (37*7*3)  — parentheses are load-bearing
    // -------------------------------------------------------------------------

    public function testDecodeFormulaUsesDivisorOf777(): void
    {
        // The *correct* decode divides by 777 in one step.
        // The *buggy* form — ($x + 105) / 37 * 7 * 3 — would divide by 37
        // first then multiply, producing id * 441 instead of id.
        $id = 42;
        $encoded = X3users_helper::camouflage($id, true);   // 42*777 - 105 = 32529

        // Correct helper decode
        $decoded = X3users_helper::camouflage($encoded, false);
        $this->assertSame($id, $decoded);

        // Demonstrate what the buggy formula would return (documents the bug)
        $buggy = intval(($encoded + 105) / 37 * 7 * 3);
        $this->assertNotSame($id, $buggy,
            'Buggy decode (missing parentheses) must NOT match original id — '
            . "id=$id, buggy_result=$buggy"
        );
    }

    // -------------------------------------------------------------------------
    // Encode is always > 0 for positive ids (sanity)
    // -------------------------------------------------------------------------

    public function testEncodedValueIsAlwaysPositive(): void
    {
        foreach ([1, 2, 5, 50, 500] as $id) {
            $this->assertGreaterThan(0, X3users_helper::camouflage($id, true),
                "Encoded value for id=$id must be positive"
            );
        }
    }

    // -------------------------------------------------------------------------
    // Default argument: no second argument → encode (input=true)
    // -------------------------------------------------------------------------

    public function testDefaultArgumentIsEncode(): void
    {
        $id = 7;
        $this->assertSame(
            X3users_helper::camouflage($id, true),
            X3users_helper::camouflage($id),
            'Calling camouflage() without second argument must encode (input=true)'
        );
    }
}
