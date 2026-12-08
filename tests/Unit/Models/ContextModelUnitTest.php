<?php
/**
 * Unit tests for Context_model.
 *
 * Covers:
 *   exists()
 *     - Returns 0 when no match
 *     - Returns > 0 when context xkey already in use
 *     - $id = 0 → no "AND id <> N" clause
 *     - $id > 0 → "AND id <> N" clause is present
 *     - int-casts the result
 *
 *   get_max_code()
 *     - Returns int cast of MAX(code)
 *     - Returns 0 when DB returns false (no contexts yet)
 *     - Passes id_area and lang to SQL
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'cms/models/Dictionary_model.php';
require_once PATH . 'cms/models/Context_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Context_model;
use X3CMS\X4Model_core;

class ContextModelUnitTest extends TestCase
{
    private X4StubDb $stub;
    private Context_model $model;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        X4Model_core::setTestDb($this->stub);
        $this->model = new Context_model();
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
        $this->stub->reset();
    }

    // -------------------------------------------------------------------------
    // exists()
    // -------------------------------------------------------------------------

    public function testExistsReturnsZeroWhenNoMatch(): void
    {
        $this->stub->addVarResponse(0);
        $result = $this->model->exists(['id_area' => 1, 'lang' => 'en', 'xkey' => 'blog']);
        $this->assertSame(0, $result);
    }

    public function testExistsReturnsPositiveWhenMatchFound(): void
    {
        $this->stub->addVarResponse(1);
        $result = $this->model->exists(['id_area' => 1, 'lang' => 'en', 'xkey' => 'blog']);
        $this->assertGreaterThan(0, $result);
    }

    public function testExistsIntCastsDbResult(): void
    {
        $this->stub->addVarResponse('2');
        $result = $this->model->exists(['id_area' => 1, 'lang' => 'en', 'xkey' => 'news']);
        $this->assertIsInt($result);
        $this->assertSame(2, $result);
    }

    public function testExistsWithZeroIdDoesNotAddExclusionClause(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists(['id_area' => 1, 'lang' => 'en', 'xkey' => 'news'], 0);
        $this->assertStringNotContainsString('id <>', $this->stub->lastQuery());
    }

    public function testExistsWithNonZeroIdAddsExclusionClause(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists(['id_area' => 1, 'lang' => 'en', 'xkey' => 'news'], 8);
        $this->assertStringContainsString('id <> 8', $this->stub->lastQuery());
    }

    public function testExistsQueryContainsXkey(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists(['id_area' => 1, 'lang' => 'en', 'xkey' => 'portfolio']);
        $this->assertStringContainsString('portfolio', $this->stub->lastQuery());
    }

    public function testExistsFiresExactlyOneQuery(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists(['id_area' => 1, 'lang' => 'en', 'xkey' => 'test']);
        $this->assertCount(1, $this->stub->queries());
    }

    // -------------------------------------------------------------------------
    // get_max_code()
    // -------------------------------------------------------------------------

    public function testGetMaxCodeReturnsInt(): void
    {
        $this->stub->addVarResponse(4);
        $result = $this->model->get_max_code(1, 'en');
        $this->assertIsInt($result);
        $this->assertSame(4, $result);
    }

    public function testGetMaxCodeReturnsZeroWhenNoContexts(): void
    {
        // MAX() on empty table returns NULL → false from query_var → cast to 0
        $this->stub->addVarResponse(false);
        $this->assertSame(0, $this->model->get_max_code(1, 'en'));
    }

    public function testGetMaxCodeCastsStringToInt(): void
    {
        $this->stub->addVarResponse('7');
        $result = $this->model->get_max_code(1, 'en');
        $this->assertIsInt($result);
        $this->assertSame(7, $result);
    }

    public function testGetMaxCodePassesIdAreaToSql(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->get_max_code(11, 'en');
        $this->assertStringContainsString('11', $this->stub->lastQuery());
    }

    public function testGetMaxCodePassesLangToSql(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->get_max_code(1, 'fr');
        $this->assertStringContainsString('fr', $this->stub->lastQuery());
    }
}
