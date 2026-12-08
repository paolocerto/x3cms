<?php
/**
 * Unit tests for Language_model.
 *
 * Covers:
 *   rtl()
 *     - Returns 1 for a known RTL language (DB returns 1)
 *     - Returns 0 for an LTR language (DB returns 0)
 *     - Returns 0 when language is not found (DB returns false/null)
 *
 *   exists()
 *     - Returns 0 when no match (DB returns 0)
 *     - Returns > 0 when language/code already in use
 *     - When $id > 0 the "AND id <> $id" clause is appended to the query
 *     - When $id = 0 the exclusion clause is NOT present in the query
 *
 *   get_alang_array()
 *     - Returns empty array when no rows
 *     - Returns flat array of code strings from rows
 *     - Codes appear in the same order as the DB result
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'cms/models/Language_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Language_model;
use X3CMS\X4Model_core;

class LanguageModelUnitTest extends TestCase
{
    private X4StubDb $stub;
    private Language_model $model;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        X4Model_core::setTestDb($this->stub);
        $this->model = new Language_model();
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
        $this->stub->reset();
    }

    // -------------------------------------------------------------------------
    // rtl()
    // -------------------------------------------------------------------------

    public function testRtlReturnsOneForRtlLanguage(): void
    {
        $this->stub->addVarResponse(1);
        $result = $this->model->rtl('ar');
        $this->assertSame(1, $result);
    }

    public function testRtlReturnsZeroForLtrLanguage(): void
    {
        $this->stub->addVarResponse(0);
        $result = $this->model->rtl('en');
        $this->assertSame(0, $result);
    }

    public function testRtlReturnsZeroWhenLanguageNotFound(): void
    {
        // query_var returns false when nothing found; rtl() casts to int → 0
        $this->stub->addVarResponse(false);
        $result = $this->model->rtl('xx');
        $this->assertSame(0, $result);
    }

    public function testRtlFiresExactlyOneQuery(): void
    {
        $this->stub->addVarResponse(1);
        $this->model->rtl('ar');
        $this->assertCount(1, $this->stub->queries());
    }

    public function testRtlQueryContainsLanguageCode(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->rtl('he');
        $this->assertStringContainsString('he', $this->stub->lastQuery());
    }

    // -------------------------------------------------------------------------
    // exists()
    // -------------------------------------------------------------------------

    public function testExistsReturnsZeroWhenNoMatch(): void
    {
        $this->stub->addVarResponse(0);
        $result = $this->model->exists(['language' => 'English', 'code' => 'en']);
        $this->assertSame(0, $result);
    }

    public function testExistsReturnsPositiveIntWhenMatchFound(): void
    {
        $this->stub->addVarResponse(1);
        $result = $this->model->exists(['language' => 'English', 'code' => 'en']);
        $this->assertGreaterThan(0, $result);
    }

    public function testExistsWithZeroIdDoesNotAddExclusionClause(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists(['language' => 'English', 'code' => 'en'], 0);
        $sql = $this->stub->lastQuery();
        // "AND id <> 0" must NOT be present
        $this->assertStringNotContainsString('id <>', $sql);
    }

    public function testExistsWithNonZeroIdAddsExclusionClause(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists(['language' => 'English', 'code' => 'en'], 7);
        $sql = $this->stub->lastQuery();
        $this->assertStringContainsString('id <> 7', $sql);
    }

    public function testExistsFiresExactlyOneQuery(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists(['language' => 'Foo', 'code' => 'fo']);
        $this->assertCount(1, $this->stub->queries());
    }

    // -------------------------------------------------------------------------
    // get_alang_array()
    // -------------------------------------------------------------------------

    public function testGetAlangArrayReturnsEmptyArrayWhenNoRows(): void
    {
        $this->stub->addRowsResponse([]);
        $result = $this->model->get_alang_array(2);
        $this->assertSame([], $result);
    }

    public function testGetAlangArrayReturnsFlatCodeArray(): void
    {
        $this->stub->addRowsResponse([
            (object)['code' => 'en'],
            (object)['code' => 'it'],
            (object)['code' => 'de'],
        ]);
        $result = $this->model->get_alang_array(2);
        $this->assertSame(['en', 'it', 'de'], $result);
    }

    public function testGetAlangArrayPreservesDbOrder(): void
    {
        $this->stub->addRowsResponse([
            (object)['code' => 'zh'],
            (object)['code' => 'ar'],
            (object)['code' => 'en'],
        ]);
        $result = $this->model->get_alang_array(3);
        $this->assertSame('zh', $result[0]);
        $this->assertSame('ar', $result[1]);
        $this->assertSame('en', $result[2]);
    }

    public function testGetAlangArrayPassesIdAreaToQuery(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_alang_array(5);
        $this->assertStringContainsString('5', $this->stub->lastQuery());
    }
}
