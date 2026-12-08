<?php
/**
 * Unit tests for Group_model.
 *
 * Covers:
 *   get_groups()
 *     - Fires exactly one query
 *     - Returns rows from DB
 *
 *   get_group_by_user()
 *     - Passes id_user to SQL query
 *     - Returns a row from DB
 *     - Returns false when user has no group
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'cms/models/Group_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Group_model;
use X3CMS\X4Model_core;

class GroupModelTest extends TestCase
{
    private X4StubDb $stub;
    private Group_model $model;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        X4Model_core::setTestDb($this->stub);
        $this->model = new Group_model();
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
        $this->stub->reset();
    }

    // -------------------------------------------------------------------------
    // get_groups()
    // -------------------------------------------------------------------------

    public function testGetGroupsFiresExactlyOneQuery(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_groups();
        $this->assertCount(1, $this->stub->queries());
    }

    public function testGetGroupsReturnsRowsFromDb(): void
    {
        $rows = [(object)['id' => 1, 'name' => 'editors']];
        $this->stub->addRowsResponse($rows);
        $result = $this->model->get_groups();
        $this->assertSame($rows, $result);
    }

    public function testGetGroupsReturnsEmptyArrayWhenNoGroups(): void
    {
        $this->stub->addRowsResponse([]);
        $this->assertSame([], $this->model->get_groups());
    }

    // -------------------------------------------------------------------------
    // get_group_by_user()
    // -------------------------------------------------------------------------

    public function testGetGroupByUserPassesIdUserToSql(): void
    {
        $this->stub->addRowResponse(false);
        $this->model->get_group_by_user(33);
        $this->assertStringContainsString('33', $this->stub->lastQuery());
    }

    public function testGetGroupByUserReturnsGroupRow(): void
    {
        $row = (object)['id' => 2, 'name' => 'admins'];
        $this->stub->addRowResponse($row);
        $result = $this->model->get_group_by_user(5);
        $this->assertSame($row, $result);
    }

    public function testGetGroupByUserReturnsFalseWhenNotFound(): void
    {
        $this->stub->addRowResponse(false);
        $result = $this->model->get_group_by_user(999);
        $this->assertFalse($result);
    }
}
