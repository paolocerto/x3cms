<?php
/**
 * Unit tests for X4Model_core with an injected stub DB.
 *
 * These tests run completely without Docker or a live database.
 * They prove that:
 *   (a) X4Model_core::setTestDb() lets every model use a stub instead of the real driver
 *   (b) model methods (get_all, get_by_id, insert, update, delete, find, get_var)
 *       produce the expected return values when the DB stub is primed
 *   (c) the container can bind and resolve models that automatically pick up the stub
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'cms/models/Area_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Area_model;
use X3CMS\X4Container_core;
use X3CMS\X4Model_core;

class ModelDbInjectionTest extends TestCase
{
    private X4StubDb $stub;
    private Area_model $model;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        // Install the stub globally — every model constructed in this test uses it
        X4Model_core::setTestDb($this->stub);
        $this->model = new Area_model();
    }

    protected function tearDown(): void
    {
        // Always clear so other test suites get the real driver
        X4Model_core::setTestDb(null);
    }

    // -------------------------------------------------------------------------
    // get_all()
    // -------------------------------------------------------------------------

    public function testGetAllReturnsRowsPrimedInStub(): void
    {
        $this->stub->addRowsResponse([
            (object)['id' => 1, 'name' => 'admin'],
            (object)['id' => 2, 'name' => 'public'],
        ]);

        $rows = $this->model->get_all();

        $this->assertCount(2, $rows);
        $this->assertSame('admin',  $rows[0]->name);
        $this->assertSame('public', $rows[1]->name);
    }

    public function testGetAllReturnsEmptyArrayWhenStubNotPrimed(): void
    {
        $rows = $this->model->get_all();
        $this->assertSame([], $rows);
    }

    // -------------------------------------------------------------------------
    // get_by_id()
    // -------------------------------------------------------------------------

    public function testGetByIdReturnsRowWhenStubPrimed(): void
    {
        $this->stub->addRowResponse((object)['id' => 3, 'name' => 'private']);

        $row = $this->model->get_by_id(3);

        $this->assertIsObject($row);
        $this->assertSame('private', $row->name);
    }

    public function testGetByIdReturnsFalseWhenStubNotPrimed(): void
    {
        $row = $this->model->get_by_id(999);
        $this->assertFalse($row);
    }

    // -------------------------------------------------------------------------
    // find()
    // -------------------------------------------------------------------------

    public function testFindReturnsSingleRowWhenPrimed(): void
    {
        $this->stub->addRowResponse((object)['id' => 2, 'name' => 'public']);

        $row = $this->model->find('areas', '*', ['name' => 'public']);

        $this->assertIsObject($row);
        $this->assertSame('public', $row->name);
    }

    // -------------------------------------------------------------------------
    // get_var()
    // -------------------------------------------------------------------------

    public function testGetVarReturnsScalar(): void
    {
        $this->stub->addVarResponse('public');

        $name = $this->model->get_var(2, 'areas', 'name');

        $this->assertSame('public', $name);
    }

    // -------------------------------------------------------------------------
    // insert()
    // -------------------------------------------------------------------------

    public function testInsertReturnsLastInsertIdAndAffectedRows(): void
    {
        $this->stub->addExecResponse(42, 1);

        [$id, $affected] = $this->model->insert(['name' => 'test', 'title' => 'Test']);

        $this->assertSame(42, $id);
        $this->assertSame(1,  $affected);
    }

    // -------------------------------------------------------------------------
    // update()
    // -------------------------------------------------------------------------

    public function testUpdateReturnsIdAndAffectedRows(): void
    {
        $this->stub->addExecResponse(7, 1);

        [$id, $affected] = $this->model->update(7, ['title' => 'Updated']);

        $this->assertSame(7, $id);
        $this->assertSame(1, $affected);
    }

    // -------------------------------------------------------------------------
    // delete()
    // -------------------------------------------------------------------------

    public function testDeleteReturnsIdAndAffectedRows(): void
    {
        $this->stub->addExecResponse(7, 1);

        [$id, $affected] = $this->model->delete(7);

        $this->assertSame(7, $id);
        $this->assertSame(1, $affected);
    }

    // -------------------------------------------------------------------------
    // SQL query recording
    // -------------------------------------------------------------------------

    public function testStubRecordsQueryStrings(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_all('areas', '*', ['name' => 'admin']);

        $queries = $this->stub->queries();

        $this->assertCount(1, $queries);
        $this->assertStringContainsString('SELECT', strtoupper($queries[0]));
        $this->assertStringContainsString('areas',  $queries[0]);
    }

    // -------------------------------------------------------------------------
    // Container integration — resolve model via container; stub is auto-picked-up
    // -------------------------------------------------------------------------

    public function testContainerMakeAutoWiresModelWithGlobalStub(): void
    {
        // The stub is already installed by setUp(); any new Area_model gets it
        $container = new X4Container_core();

        $this->stub->addRowsResponse([
            (object)['id' => 1, 'name' => 'admin'],
        ]);

        /** @var Area_model $model */
        $model = $container->make(Area_model::class);
        $rows  = $model->get_all();

        $this->assertCount(1, $rows);
        $this->assertSame('admin', $rows[0]->name);
    }

    public function testContainerBindReturnsNewInstancePerCall(): void
    {
        $container = new X4Container_core();
        $container->bind(Area_model::class, fn($c) => new Area_model());

        $a = $container->make(Area_model::class);
        $b = $container->make(Area_model::class);

        $this->assertNotSame($a, $b, 'bind() must produce a new instance each time');
    }

    public function testContainerSingletonSharesModelInstance(): void
    {
        $container = new X4Container_core();
        $container->singleton(Area_model::class, fn($c) => new Area_model());

        $a = $container->make(Area_model::class);
        $b = $container->make(Area_model::class);

        $this->assertSame($a, $b, 'singleton() must return the same instance');
    }
}
