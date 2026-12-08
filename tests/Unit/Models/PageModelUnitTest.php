<?php
/**
 * Unit tests for Page_model.
 *
 * The constructor is overloaded: when $id_page = 0 (default) no DB query is
 * fired — the model is initialised from the explicit $id_area / $lang params.
 * All tests use this code path.
 *
 * Covers:
 *   get_id_area() / get_lang()
 *     - Accessors return the values passed to the constructor
 *
 *   exists()
 *     - Returns 0 when no match
 *     - Returns > 0 when URL already in use
 *     - $id = 0 → no "AND id <> N" clause
 *     - $id > 0 → "AND id <> N" clause is present
 *     - Query contains the URL being checked
 *     - Uses id_area and lang from the constructor (not parameters)
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'cms/models/Menu_model.php';
require_once PATH . 'cms/models/Section_model.php';
require_once PATH . 'cms/models/Page_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Page_model;
use X3CMS\X4Model_core;

class PageModelUnitTest extends TestCase
{
    private X4StubDb $stub;
    private Page_model $model;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        X4Model_core::setTestDb($this->stub);
        // id_page = 0 → no DB query during construction
        $this->model = new Page_model(3, 'en');
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
        $this->stub->reset();
    }

    // -------------------------------------------------------------------------
    // Accessors
    // -------------------------------------------------------------------------

    public function testGetIdAreaReturnsConstructorValue(): void
    {
        $this->assertSame(3, $this->model->get_id_area());
    }

    public function testGetLangReturnsConstructorValue(): void
    {
        $this->assertSame('en', $this->model->get_lang());
    }

    // -------------------------------------------------------------------------
    // exists()
    // -------------------------------------------------------------------------

    public function testExistsReturnsZeroWhenNoMatch(): void
    {
        $this->stub->addVarResponse(0);
        $result = $this->model->exists('about');
        $this->assertSame(0, $result);
    }

    public function testExistsReturnsPositiveWhenUrlAlreadyTaken(): void
    {
        $this->stub->addVarResponse(1);
        $result = $this->model->exists('about');
        $this->assertGreaterThan(0, $result);
    }

    public function testExistsIntCastsDbResult(): void
    {
        $this->stub->addVarResponse('2');
        $result = $this->model->exists('home');
        $this->assertIsInt($result);
        $this->assertSame(2, $result);
    }

    public function testExistsWithZeroIdDoesNotAddExclusionClause(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists('contact', 0);
        $this->assertStringNotContainsString('id <>', $this->stub->lastQuery());
    }

    public function testExistsWithNonZeroIdAddsExclusionClause(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists('contact', 12);
        $this->assertStringContainsString('id <> 12', $this->stub->lastQuery());
    }

    public function testExistsQueryContainsUrl(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists('unique-page-url');
        $this->assertStringContainsString('unique-page-url', $this->stub->lastQuery());
    }

    public function testExistsQueryContainsIdAreaFromConstructor(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists('home');
        $this->assertStringContainsString('3', $this->stub->lastQuery());
    }

    public function testExistsQueryContainsLangFromConstructor(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists('home');
        $this->assertStringContainsString('en', $this->stub->lastQuery());
    }

    public function testExistsFiresExactlyOneQuery(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists('test-url');
        $this->assertCount(1, $this->stub->queries());
    }
}
