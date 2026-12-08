<?php
/**
 * Unit tests for Category_model.
 *
 * Covers:
 *   get_categories()
 *     - tag = 'xxxall'  → no WHERE tag clause in SQL
 *     - tag = ''        → AND c.tag = '' clause present
 *     - tag = 'news'    → AND c.tag = 'news' clause present
 *     - returns array from query()
 *
 *   exists()
 *     - Returns 0 when no match (DB returns 0)
 *     - Returns > 0 when a match is found
 *     - $id = 0 → no "AND id <> N" clause
 *     - $id > 0 → "AND id <> N" clause is present
 *     - int-casts the DB result
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'cms/models/Category_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Category_model;
use X3CMS\X4Model_core;

class CategoryModelTest extends TestCase
{
    private X4StubDb $stub;
    private Category_model $model;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        X4Model_core::setTestDb($this->stub);
        $this->model = new Category_model();
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
        $this->stub->reset();
    }

    // -------------------------------------------------------------------------
    // get_categories() — tag switch
    // -------------------------------------------------------------------------

    public function testGetCategoriesWithXxxallTagAddsNoTagWhereClause(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_categories(1, 'en', 'xxxall');
        $sql = $this->stub->lastQuery();
        // The SELECT and ORDER BY always reference c.tag; only the WHERE filter must be absent
        $this->assertStringNotContainsString('AND c.tag =', $sql);
    }

    public function testGetCategoriesWithEmptyTagAddsEmptyTagClause(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_categories(1, 'en', '');
        $sql = $this->stub->lastQuery();
        $this->assertStringContainsString("c.tag = ''", $sql);
    }

    public function testGetCategoriesWithSpecificTagAddsTagClause(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_categories(1, 'en', 'news');
        $sql = $this->stub->lastQuery();
        $this->assertStringContainsString('news', $sql);
    }

    public function testGetCategoriesReturnsRowsFromDb(): void
    {
        $expected = [(object)['id' => 1, 'name' => 'Alpha'], (object)['id' => 2, 'name' => 'Beta']];
        $this->stub->addRowsResponse($expected);
        $result = $this->model->get_categories(1, 'en');
        $this->assertSame($expected, $result);
    }

    public function testGetCategoriesPassesIdAreaToQuery(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_categories(42, 'fr');
        $this->assertStringContainsString('42', $this->stub->lastQuery());
    }

    public function testGetCategoriesPassesLangToQuery(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_categories(1, 'de');
        $this->assertStringContainsString('de', $this->stub->lastQuery());
    }

    // -------------------------------------------------------------------------
    // exists()
    // -------------------------------------------------------------------------

    public function testExistsReturnsZeroWhenNoMatch(): void
    {
        $this->stub->addVarResponse(0);
        $result = $this->model->exists(['id_area' => 1, 'lang' => 'en', 'name' => 'News']);
        $this->assertSame(0, $result);
    }

    public function testExistsReturnsPositiveWhenMatchFound(): void
    {
        $this->stub->addVarResponse(1);
        $result = $this->model->exists(['id_area' => 1, 'lang' => 'en', 'name' => 'News']);
        $this->assertGreaterThan(0, $result);
    }

    public function testExistsIntCastsDbResult(): void
    {
        $this->stub->addVarResponse('3');
        $result = $this->model->exists(['id_area' => 1, 'lang' => 'en', 'name' => 'News']);
        $this->assertIsInt($result);
        $this->assertSame(3, $result);
    }

    public function testExistsWithZeroIdDoesNotAddExclusionClause(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists(['id_area' => 1, 'lang' => 'en', 'name' => 'News'], 0);
        $this->assertStringNotContainsString('id <>', $this->stub->lastQuery());
    }

    public function testExistsWithNonZeroIdAddsExclusionClause(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists(['id_area' => 1, 'lang' => 'en', 'name' => 'News'], 15);
        $this->assertStringContainsString('id <> 15', $this->stub->lastQuery());
    }

    public function testExistsQueryContainsCategoryName(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists(['id_area' => 1, 'lang' => 'en', 'name' => 'UniqueCategory']);
        $this->assertStringContainsString('UniqueCategory', $this->stub->lastQuery());
    }
}
