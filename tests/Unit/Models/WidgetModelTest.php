<?php
/**
 * Unit tests for Widget_model.
 *
 * Covers:
 *   get_my_widgets()
 *     - xon < 2 → adds "AND x.xon = N" clause to SQL
 *     - xon = 2 (default) → no xon filter in SQL
 *     - Returns rows from DB
 *
 *   get_max_pos()
 *     - Returns int cast of (MAX(xpos) + 1)
 *     - Returns 0 when DB returns false (no widgets yet)
 *     - Passes id_user to SQL
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'cms/models/Widget_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Widget_model;
use X3CMS\X4Model_core;

class WidgetModelTest extends TestCase
{
    private X4StubDb $stub;
    private Widget_model $model;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        X4Model_core::setTestDb($this->stub);
        $this->model = new Widget_model();
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
        $this->stub->reset();
    }

    // -------------------------------------------------------------------------
    // get_my_widgets()
    // -------------------------------------------------------------------------

    public function testGetMyWidgetsWithXonZeroAddsXonClause(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_my_widgets(0);
        $this->assertStringContainsString('x.xon = 0', $this->stub->lastQuery());
    }

    public function testGetMyWidgetsWithXonOneAddsXonClause(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_my_widgets(1);
        $this->assertStringContainsString('x.xon = 1', $this->stub->lastQuery());
    }

    public function testGetMyWidgetsWithXonTwoAddsNoXonFilter(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_my_widgets(2);
        $this->assertStringNotContainsString('x.xon =', $this->stub->lastQuery());
    }

    public function testGetMyWidgetsDefaultXonIsTwo(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_my_widgets();
        $this->assertStringNotContainsString('x.xon =', $this->stub->lastQuery());
    }

    public function testGetMyWidgetsReturnsRowsFromDb(): void
    {
        $rows = [(object)['id' => 1, 'name' => 'weather']];
        $this->stub->addRowsResponse($rows);
        $result = $this->model->get_my_widgets(1);
        $this->assertSame($rows, $result);
    }

    public function testGetMyWidgetsFiresExactlyOneQuery(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_my_widgets(2);
        $this->assertCount(1, $this->stub->queries());
    }

    // -------------------------------------------------------------------------
    // get_max_pos()
    // -------------------------------------------------------------------------

    public function testGetMaxPosReturnsInt(): void
    {
        $this->stub->addVarResponse(6);
        $result = $this->model->get_max_pos(1);
        $this->assertIsInt($result);
        $this->assertSame(6, $result);
    }

    public function testGetMaxPosReturnsZeroWhenDbReturnsFalse(): void
    {
        $this->stub->addVarResponse(false);
        $this->assertSame(0, $this->model->get_max_pos(1));
    }

    public function testGetMaxPosCastsStringToInt(): void
    {
        $this->stub->addVarResponse('4');
        $result = $this->model->get_max_pos(1);
        $this->assertIsInt($result);
        $this->assertSame(4, $result);
    }

    public function testGetMaxPosPassesIdUserToSql(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->get_max_pos(77);
        $this->assertStringContainsString('77', $this->stub->lastQuery());
    }
}
