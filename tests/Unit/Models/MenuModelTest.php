<?php
/**
 * Unit tests for Menu_model.
 *
 * Covers:
 *   get_ordinal_by_url()
 *     - Returns a string (casts query_var result)
 *     - Returns empty string when not found (false → string cast)
 *     - Passes lang and url to SQL query
 *
 *   get_menus()  (ORDER BY allowlist)
 *     - order = 'name'  → SQL contains ORDER BY m.name
 *     - order = 'id'    → SQL contains ORDER BY m.id
 *     - order = invalid → falls back to 'name' (SQL does NOT contain the invalid value after ORDER BY m.)
 *
 *   get_languages()
 *     - Passes id_area to SQL query
 *     - Returns rows from DB
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'cms/models/Menu_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Menu_model;
use X3CMS\X4Model_core;

class MenuModelTest extends TestCase
{
    private X4StubDb $stub;
    private Menu_model $model;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        X4Model_core::setTestDb($this->stub);
        $this->model = new Menu_model();
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
        $this->stub->reset();
    }

    // -------------------------------------------------------------------------
    // get_ordinal_by_url()
    // -------------------------------------------------------------------------

    public function testGetOrdinalByUrlReturnsString(): void
    {
        $this->stub->addVarResponse('A001');
        $result = $this->model->get_ordinal_by_url(1, 'en', 'about');
        $this->assertIsString($result);
        $this->assertSame('A001', $result);
    }

    public function testGetOrdinalByUrlReturnsEmptyStringWhenNotFound(): void
    {
        $this->stub->addVarResponse(false);
        $result = $this->model->get_ordinal_by_url(1, 'en', 'missing');
        $this->assertSame('', $result);
    }

    public function testGetOrdinalByUrlPassesUrlToSql(): void
    {
        $this->stub->addVarResponse('');
        $this->model->get_ordinal_by_url(1, 'en', 'contact-us');
        $this->assertStringContainsString('contact-us', $this->stub->lastQuery());
    }

    public function testGetOrdinalByUrlPassesLangToSql(): void
    {
        $this->stub->addVarResponse('');
        $this->model->get_ordinal_by_url(1, 'it', 'home');
        $this->assertStringContainsString('it', $this->stub->lastQuery());
    }

    public function testGetOrdinalByUrlPassesIdAreaToSql(): void
    {
        $this->stub->addVarResponse('');
        $this->model->get_ordinal_by_url(99, 'en', 'home');
        $this->assertStringContainsString('99', $this->stub->lastQuery());
    }

    // -------------------------------------------------------------------------
    // get_menus() — ORDER BY allowlist
    // -------------------------------------------------------------------------

    public function testGetMenusWithOrderNameUsesNameInSql(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_menus(0, '', 'name');
        $this->assertStringContainsString('m.name', $this->stub->lastQuery());
    }

    public function testGetMenusWithOrderIdUsesIdInSql(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_menus(0, '', 'id');
        $this->assertStringContainsString('m.id', $this->stub->lastQuery());
    }

    public function testGetMenusWithInvalidOrderFallsBackToName(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_menus(0, '', 'DROP TABLE--');
        $sql = $this->stub->lastQuery();
        // Must fall back to 'name' — the invalid value must not appear in ORDER BY
        $this->assertStringContainsString('m.name', $sql);
        $this->assertStringNotContainsString('DROP', $sql);
    }

    public function testGetMenusDefaultOrderIsName(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_menus();
        $this->assertStringContainsString('m.name', $this->stub->lastQuery());
    }

    public function testGetMenusWithIdAreaFiltersOnArea(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_menus(7);
        $this->assertStringContainsString('7', $this->stub->lastQuery());
    }

    // -------------------------------------------------------------------------
    // get_languages()
    // -------------------------------------------------------------------------

    public function testGetLanguagesPassesIdAreaToSql(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_languages(5);
        $this->assertStringContainsString('5', $this->stub->lastQuery());
    }

    public function testGetLanguagesReturnsRowsFromDb(): void
    {
        $rows = [(object)['code' => 'en'], (object)['code' => 'it']];
        $this->stub->addRowsResponse($rows);
        $result = $this->model->get_languages(1);
        $this->assertSame($rows, $result);
    }
}
