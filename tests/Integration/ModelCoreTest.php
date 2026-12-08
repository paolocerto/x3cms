<?php
/**
 * Integration tests for X4Model_core (base methods) and Area_model (specific methods).
 *
 * Uses the `areas` and `alang` tables seeded by make test-schema.
 * Seed data guarantees:
 *   id=1  name='admin'   private=1  xdefault=0
 *   id=2  name='public'  private=0  xdefault=1
 *   id=3  name='private' private=1  xdefault=0
 *   id=4  name='pwa'     private=1  xdefault=0
 *
 * Run with:
 *   make test-db
 *
 * @group db
 */

require_once __DIR__ . '/bootstrap_db.php';
require_once PATH . 'cms/models/Area_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Area_model;
use X3CMS\X3db_driver;
use X3CMS\X4Core_core;
use X3CMS\X4Model_core;

class ModelCoreTest extends TestCase
{
    private static Area_model $model;

    // ------------------------------------------------------------------
    // One-time setup: connect and instantiate the model
    // ------------------------------------------------------------------

    public static function setUpBeforeClass(): void
    {
        X4Core_core::$db['default'] = [
            'db_type'   => 'mysql',
            'db_name'   => getenv('DB_NAME') ?: 'x3cms_test',
            'db_host'   => getenv('DB_HOST') ?: '127.0.0.1',
            'db_socket' => '',
            'db_user'   => getenv('DB_USER') ?: 'x3test',
            'db_pass'   => getenv('DB_PASS') ?: 'x3test',
            'persistent'=> false,
            'charset'   => 'utf8mb4',
        ];

        X3db_driver::$instances = [];
        self::$model = new Area_model();
    }

    // ------------------------------------------------------------------
    // X4Model_core::get_all()
    // ------------------------------------------------------------------

    public function testGetAllReturnsArrayOfObjects(): void
    {
        $rows = self::$model->get_all();
        $this->assertIsArray($rows);
        $this->assertGreaterThanOrEqual(4, count($rows));
        $this->assertIsObject($rows[0]);
    }

    public function testGetAllWithCriteriaFiltersRows(): void
    {
        $rows = self::$model->get_all('areas', '*', ['name' => 'public']);
        $this->assertCount(1, $rows);
        $this->assertSame('public', $rows[0]->name);
    }

    public function testGetAllWithSortReturnsOrderedResults(): void
    {
        $rows = self::$model->get_all('areas', '*', [], 'id DESC');
        $this->assertGreaterThanOrEqual(2, count($rows));
        // First row should have a higher id than the last
        $this->assertGreaterThan(
            (int) end($rows)->id,
            (int) $rows[0]->id
        );
    }

    public function testGetAllWithFieldsReturnsOnlyRequestedColumns(): void
    {
        $rows = self::$model->get_all('areas', 'id, name');
        $this->assertObjectHasProperty('id',   $rows[0]);
        $this->assertObjectHasProperty('name', $rows[0]);
        $this->assertObjectNotHasProperty('title', $rows[0]);
    }

    // ------------------------------------------------------------------
    // X4Model_core::get_by_id()
    // ------------------------------------------------------------------

    public function testGetByIdReturnsCorrectRow(): void
    {
        $row = self::$model->get_by_id(1);
        $this->assertIsObject($row);
        $this->assertSame('1', (string) $row->id);
        $this->assertSame('admin', $row->name);
    }

    public function testGetByIdMissingRowReturnsFalse(): void
    {
        $row = self::$model->get_by_id(999999);
        $this->assertFalse($row);
    }

    // ------------------------------------------------------------------
    // X4Model_core::get_var()
    // ------------------------------------------------------------------

    public function testGetVarReturnsScalarValue(): void
    {
        $name = self::$model->get_var(2, 'areas', 'name');
        $this->assertSame('public', $name);
    }

    public function testGetVarMissingRowReturnsEmpty(): void
    {
        $val = self::$model->get_var(999999, 'areas', 'name');
        $this->assertEmpty($val);
    }

    // ------------------------------------------------------------------
    // X4Model_core::find()
    // ------------------------------------------------------------------

    public function testFindReturnsRowMatchingCriteria(): void
    {
        $row = self::$model->find('areas', '*', ['name' => 'public']);
        $this->assertIsObject($row);
        $this->assertSame('public', $row->name);
    }

    public function testFindSingleFieldReturnsScalar(): void
    {
        $name = self::$model->find('areas', 'name', ['id' => '2']);
        $this->assertSame('public', $name);
    }

    public function testFindNoMatchReturnsFalse(): void
    {
        $row = self::$model->find('areas', '*', ['name' => '__no_such_area__']);
        $this->assertFalse($row);
    }

    // ------------------------------------------------------------------
    // X4Model_core::insert() / update() / delete()
    // ------------------------------------------------------------------

    public function testInsertCreatesRowAndReturnsId(): array
    {
        [$id, $affected] = self::$model->insert([
            'name'        => '_test_area',
            'title'       => 'Test Area',
            'description' => 'Created by integration test',
            'folder'      => 'admin',
            'id_site'     => 1,
            'id_theme'    => 1,
            'xdefault'    => 0,
            'private'     => 0,
            'xlock'       => 0,
            'xon'         => 0,
        ]);

        $this->assertGreaterThan(0, $id);
        $this->assertSame(1, $affected);

        // Return id so dependent tests can use it
        return ['id' => $id];
    }

    /**
     * @depends testInsertCreatesRowAndReturnsId
     */
    public function testUpdateModifiesRow(array $ctx): array
    {
        [$id, $affected] = self::$model->update($ctx['id'], ['title' => 'Updated Title']);

        $this->assertSame($ctx['id'], $id);
        $this->assertSame(1, $affected);

        $row = self::$model->get_by_id($ctx['id']);
        $this->assertSame('Updated Title', $row->title);

        return $ctx;
    }

    /**
     * @depends testUpdateModifiesRow
     */
    public function testDeleteRemovesRow(array $ctx): void
    {
        [$id, $affected] = self::$model->delete($ctx['id']);

        $this->assertSame($ctx['id'], $id);
        $this->assertSame(1, $affected);

        $row = self::$model->get_by_id($ctx['id']);
        $this->assertFalse($row);
    }

    // ------------------------------------------------------------------
    // Area_model::get_area_data()
    // ------------------------------------------------------------------

    public function testGetAreaDataReturnsAreaWithLangCode(): void
    {
        $row = self::$model->get_area_data(2);
        $this->assertIsObject($row);
        $this->assertSame('public', $row->name);
        // Joined from alang — xdefault=1 row for area 2
        $this->assertObjectHasProperty('code', $row);
        $this->assertSame('en', $row->code);
    }

    // ------------------------------------------------------------------
    // Area_model::get_area_id()
    // ------------------------------------------------------------------

    public function testGetAreaIdByNameReturnsCorrectId(): void
    {
        $id = self::$model->get_area_id('public');
        $this->assertSame(2, $id);
    }

    public function testGetAreaIdMissingNameReturnsZero(): void
    {
        $id = self::$model->get_area_id('__no_such_area__');
        $this->assertSame(0, $id);
    }

    // ------------------------------------------------------------------
    // Area_model::exists()
    // ------------------------------------------------------------------

    public function testExistsReturnsTrueForKnownArea(): void
    {
        $count = self::$model->exists('admin');
        $this->assertGreaterThan(0, $count);
    }

    public function testExistsReturnsFalseForUnknownArea(): void
    {
        $count = self::$model->exists('__no_such_area__');
        $this->assertSame(0, $count);
    }

    public function testExistsExcludesCurrentIdOnUpdate(): void
    {
        // exists('admin', 1) should return 0 — same name but same id, so no duplicate
        $count = self::$model->exists('admin', 1);
        $this->assertSame(0, $count);
    }
}
