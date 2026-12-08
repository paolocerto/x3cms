<?php
/**
 * Unit tests for File_model.
 *
 * Covers:
 *   get_cat()
 *     - Empty value → no LIKE clause in SQL
 *     - Non-empty value → LIKE clause present
 *     - Always passes id_area to SQL
 *
 *   get_subcat()
 *     - Empty category → no category WHERE clause
 *     - Category = '-' → no category WHERE clause
 *     - Real category → category WHERE clause present
 *     - Non-empty value → LIKE clause present in SQL
 *
 *   get_categories() / get_subcategories()
 *     - Pass id_area to SQL
 *     - Return rows from DB
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'cms/models/File_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\File_model;
use X3CMS\X4Model_core;

class FileModelTest extends TestCase
{
    private X4StubDb $stub;
    private File_model $model;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        X4Model_core::setTestDb($this->stub);
        $this->model = new File_model();
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
        $this->stub->reset();
    }

    // -------------------------------------------------------------------------
    // get_cat()
    // -------------------------------------------------------------------------

    public function testGetCatWithEmptyValueAddsNoLikeClause(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_cat(1, '');
        $this->assertStringNotContainsString('LIKE', $this->stub->lastQuery());
    }

    public function testGetCatWithValueAddsLikeClause(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_cat(1, 'photos');
        $this->assertStringContainsString('LIKE', $this->stub->lastQuery());
        $this->assertStringContainsString('photos', $this->stub->lastQuery());
    }

    public function testGetCatPassesIdAreaToSql(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_cat(5);
        $this->assertStringContainsString('5', $this->stub->lastQuery());
    }

    public function testGetCatReturnsRowsFromDb(): void
    {
        $rows = [(object)['ctg' => 'photos'], (object)['ctg' => 'docs']];
        $this->stub->addRowsResponse($rows);
        $result = $this->model->get_cat(1);
        $this->assertSame($rows, $result);
    }

    // -------------------------------------------------------------------------
    // get_subcat()
    // -------------------------------------------------------------------------

    public function testGetSubcatWithEmptyCategoryAddsNoCategoryClause(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_subcat(1, '');
        $this->assertStringNotContainsString('category =', $this->stub->lastQuery());
    }

    public function testGetSubcatWithDashCategoryAddsNoCategoryClause(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_subcat(1, '-');
        $this->assertStringNotContainsString('category =', $this->stub->lastQuery());
    }

    public function testGetSubcatWithRealCategoryAddsCategoryClause(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_subcat(1, 'photos');
        $this->assertStringContainsString('category', $this->stub->lastQuery());
        $this->assertStringContainsString('photos', $this->stub->lastQuery());
    }

    public function testGetSubcatWithValueAddsLikeClause(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_subcat(1, 'photos', 'thumb');
        $this->assertStringContainsString('LIKE', $this->stub->lastQuery());
        $this->assertStringContainsString('thumb', $this->stub->lastQuery());
    }

    public function testGetSubcatPassesIdAreaToSql(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_subcat(9);
        $this->assertStringContainsString('9', $this->stub->lastQuery());
    }

    // -------------------------------------------------------------------------
    // get_categories()
    // -------------------------------------------------------------------------

    public function testGetCategoriesPassesIdAreaToSql(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_categories(4);
        $this->assertStringContainsString('4', $this->stub->lastQuery());
    }

    public function testGetCategoriesReturnsRowsFromDb(): void
    {
        $rows = [(object)['category' => 'backgrounds']];
        $this->stub->addRowsResponse($rows);
        $result = $this->model->get_categories(1);
        $this->assertSame($rows, $result);
    }

    // -------------------------------------------------------------------------
    // get_subcategories()
    // -------------------------------------------------------------------------

    public function testGetSubcategoriesPassesBothParamsToSql(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_subcategories(3, 'icons');
        $sql = $this->stub->lastQuery();
        $this->assertStringContainsString('3', $sql);
        $this->assertStringContainsString('icons', $sql);
    }

    public function testGetSubcategoriesReturnsRowsFromDb(): void
    {
        $rows = [(object)['subcategory' => 'small'], (object)['subcategory' => 'large']];
        $this->stub->addRowsResponse($rows);
        $result = $this->model->get_subcategories(1, 'icons');
        $this->assertSame($rows, $result);
    }
}
