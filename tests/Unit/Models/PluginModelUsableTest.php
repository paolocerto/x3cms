<?php
/**
 * Regression tests for X4Plugin_model::usable() memoization.
 *
 * Before the fix, every call to usable() fired a query_var() against the DB.
 * After the fix a static per-request cache ensures the DB is consulted at most
 * once per (plugin_name, id_area) pair within the same PHP process/request.
 *
 * We use unique plugin names in each test (via uniqid()) to avoid collision
 * with the shared static cache across the test suite.
 *
 * Covers:
 *   - First call for a new pair hits the DB
 *   - Second call for the same pair does NOT hit the DB
 *   - Cached value equals the value returned by the first call
 *   - Different (plugin, area) combinations each hit the DB once
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'system/models/X4Plugin_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\X4Model_core;
use X3CMS\X4Plugin_model;

class PluginModelUsableTest extends TestCase
{
    private X4StubDb $stub;
    private X4Plugin_model $model;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        X4Model_core::setTestDb($this->stub);
        $this->model = new X4Plugin_model();
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
        $this->stub->reset();
    }

    // -------------------------------------------------------------------------
    // First call hits the DB
    // -------------------------------------------------------------------------

    public function testFirstCallQueriesDb(): void
    {
        $plugin = 'plug_'.uniqid();   // unique key avoids static cache pollution
        $this->stub->addVarResponse(1);

        $result = $this->model->usable($plugin, 10);

        $this->assertSame(1, $result);
        $this->assertCount(1, $this->stub->queries(), 'First call must hit the DB');
    }

    // -------------------------------------------------------------------------
    // Second call for the same (plugin, area) uses the cache — no extra query
    // -------------------------------------------------------------------------

    public function testSecondCallDoesNotQueryDb(): void
    {
        $plugin = 'plug_'.uniqid();
        $this->stub->addVarResponse(1);   // only one response primed

        $this->model->usable($plugin, 11);   // first call — hits DB
        $this->model->usable($plugin, 11);   // second call — must use cache

        $this->assertCount(1, $this->stub->queries(),
            'Repeated call for same (plugin, area) must not add a DB query');
    }

    // -------------------------------------------------------------------------
    // The cached value is returned correctly
    // -------------------------------------------------------------------------

    public function testCachedValueMatchesOriginalDbResult(): void
    {
        $plugin = 'plug_'.uniqid();
        $this->stub->addVarResponse(1);

        $first  = $this->model->usable($plugin, 12);
        $second = $this->model->usable($plugin, 12);

        $this->assertSame($first, $second, 'Cached value must equal the original DB result');
    }

    public function testDisabledPluginReturnsCachedZero(): void
    {
        $plugin = 'plug_'.uniqid();
        $this->stub->addVarResponse(0);   // plugin is disabled (xon = 0)

        $first  = $this->model->usable($plugin, 13);
        $second = $this->model->usable($plugin, 13);

        $this->assertSame(0, $first);
        $this->assertSame(0, $second,  'Disabled (0) result must also be cached');
        $this->assertCount(1, $this->stub->queries());
    }

    // -------------------------------------------------------------------------
    // Different (plugin, area) pairs each consult the DB independently
    // -------------------------------------------------------------------------

    public function testDifferentAreaHitsDbSeparately(): void
    {
        $plugin = 'plug_'.uniqid();
        $this->stub->addVarResponse(1);   // area 20
        $this->stub->addVarResponse(0);   // area 21

        $r20 = $this->model->usable($plugin, 20);
        $r21 = $this->model->usable($plugin, 21);

        $this->assertSame(1, $r20);
        $this->assertSame(0, $r21);
        $this->assertCount(2, $this->stub->queries(),
            'Each distinct (plugin, area) pair must hit the DB once');
    }

    public function testDifferentPluginSameAreaHitsDbSeparately(): void
    {
        $plug1 = 'plug_'.uniqid();
        $plug2 = 'plug_'.uniqid();
        $this->stub->addVarResponse(1);
        $this->stub->addVarResponse(1);

        $this->model->usable($plug1, 30);
        $this->model->usable($plug2, 30);

        $this->assertCount(2, $this->stub->queries(),
            'Two distinct plugin names in the same area must each hit the DB once');
    }

    // -------------------------------------------------------------------------
    // A second model instance shares the same static cache
    // -------------------------------------------------------------------------

    public function testNewModelInstanceSharesCache(): void
    {
        $plugin = 'plug_'.uniqid();
        $this->stub->addVarResponse(1);

        // First call via $this->model
        $this->model->usable($plugin, 40);

        // Second model instance — static cache is shared, so no extra query
        X4Model_core::setTestDb($this->stub);
        $model2 = new X4Plugin_model();
        $model2->usable($plugin, 40);

        $this->assertCount(1, $this->stub->queries(),
            'A new model instance must reuse the static cache for already-seen keys');
    }
}
