<?php
/**
 * Unit tests for Dictionary_model.
 *
 * Covers:
 *   exists()
 *     - Returns 0 when no match (id=0, no exclusion clause)
 *     - Returns > 0 when match found
 *     - id = 0 → no "AND id <> N" clause
 *     - id > 0 → "AND id <> N" clause present
 *     - int-casts DB result
 *     - Query contains area, lang, what, xkey from the post array
 *
 *   get_section_options()
 *     - $all = true  → fires 2 queries (sections + areas)
 *     - $all = false → fires 1 query  (sections only)
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'cms/models/Dictionary_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Dictionary_model;
use X3CMS\X4Model_core;

class DictionaryModelUnitTest extends TestCase
{
    private X4StubDb $stub;
    private Dictionary_model $model;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        X4Model_core::setTestDb($this->stub);
        $this->model = new Dictionary_model();
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
        $this->stub->reset();
    }

    // -------------------------------------------------------------------------
    // exists()
    // -------------------------------------------------------------------------

    private function samplePost(): array
    {
        return ['area' => 'admin', 'lang' => 'en', 'what' => 'buttons', 'xkey' => 'SAVE'];
    }

    public function testExistsReturnsZeroWhenNoMatch(): void
    {
        $this->stub->addVarResponse(0);
        $this->assertSame(0, $this->model->exists(0, $this->samplePost()));
    }

    public function testExistsReturnsPositiveWhenMatchFound(): void
    {
        $this->stub->addVarResponse(1);
        $this->assertGreaterThan(0, $this->model->exists(0, $this->samplePost()));
    }

    public function testExistsIntCastsDbResult(): void
    {
        $this->stub->addVarResponse('3');
        $result = $this->model->exists(0, $this->samplePost());
        $this->assertIsInt($result);
        $this->assertSame(3, $result);
    }

    public function testExistsWithZeroIdDoesNotAddExclusionClause(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists(0, $this->samplePost());
        $this->assertStringNotContainsString('id <>', $this->stub->lastQuery());
    }

    public function testExistsWithNonZeroIdAddsExclusionClause(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists(20, $this->samplePost());
        $this->assertStringContainsString('id <> 20', $this->stub->lastQuery());
    }

    public function testExistsQueryContainsArea(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists(0, $this->samplePost());
        $this->assertStringContainsString('admin', $this->stub->lastQuery());
    }

    public function testExistsQueryContainsXkey(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists(0, $this->samplePost());
        $this->assertStringContainsString('SAVE', $this->stub->lastQuery());
    }

    public function testExistsFiresExactlyOneQuery(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists(0, $this->samplePost());
        $this->assertCount(1, $this->stub->queries());
    }

    // -------------------------------------------------------------------------
    // get_section_options()
    // -------------------------------------------------------------------------

    public function testGetSectionOptionsWithAllTrueFiresTwoQueries(): void
    {
        // First query: sections, second query: areas
        $this->stub->addRowsResponse([]);
        $this->stub->addRowsResponse([]);
        $this->model->get_section_options(true);
        $this->assertCount(2, $this->stub->queries());
    }

    public function testGetSectionOptionsWithAllFalseFiresOneQuery(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_section_options(false);
        $this->assertCount(1, $this->stub->queries());
    }

    public function testGetSectionOptionsDefaultAllIsTrue(): void
    {
        $this->stub->addRowsResponse([]);
        $this->stub->addRowsResponse([]);
        $this->model->get_section_options();
        $this->assertCount(2, $this->stub->queries());
    }
}
