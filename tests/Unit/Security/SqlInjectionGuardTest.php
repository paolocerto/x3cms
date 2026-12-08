<?php
/**
 * Security regression tests for SQL injection guards added in Phase B.
 *
 * Tests two guards:
 *
 *   1. Permission_model::get_detail() — the $table parameter arrives from the URL route
 *      and is interpolated directly into SQL in the `default` branch.  A preg_match
 *      allowlist rejects anything that isn't [a-zA-Z0-9_].
 *
 *   2. Menu_model::get_menus() — the $order parameter controls an ORDER BY clause.
 *      An in_array allowlist forces it to 'id' or 'name' (falls back to 'name').
 *
 * Both tests run with the stub DB — no Docker needed.
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'system/helpers/X4Array_helper.php';
require_once PATH . 'cms/models/Permission_model.php';
require_once PATH . 'cms/models/Menu_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Menu_model;
use X3CMS\Permission_model;
use X3CMS\X4Model_core;

class SqlInjectionGuardTest extends TestCase
{
    private X4StubDb $stub;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        X4Model_core::setTestDb($this->stub);
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
    }

    // =========================================================================
    // Permission_model::get_detail() — table name allowlist
    // =========================================================================

    /**
     * A table name that contains only alphanumerics and underscores
     * reaches the `default` branch and runs a query.
     */
    public function testGetDetailWithValidUnknownTableExecutesQuery(): void
    {
        $this->stub->addRowsResponse([
            (object)['id' => 1, 'name' => 'item_one', 'description' => '', 'level' => 2],
        ]);

        $mod  = new Permission_model();
        $rows = $mod->get_detail(1, 1, 'my_plugin_table');

        // A query must have been sent to the stub
        $this->assertNotEmpty($this->stub->queries(), 'Valid table name must trigger a SQL query');
        $this->assertCount(1, $rows);
    }

    /**
     * A table name containing a semicolon (classic injection vector) must
     * be rejected immediately — no SQL reaches the DB.
     */
    public function testGetDetailRejectsSemicolonInTableName(): void
    {
        $mod  = new Permission_model();
        $rows = $mod->get_detail(1, 1, "users; DROP TABLE users; --");

        $this->assertSame([], $rows, 'Table name with semicolon must return []');
        $this->assertEmpty($this->stub->queries(), 'No SQL must be sent when table name is invalid');
    }

    /**
     * A table name with a space must be rejected.
     */
    public function testGetDetailRejectsSpaceInTableName(): void
    {
        $mod  = new Permission_model();
        $rows = $mod->get_detail(1, 1, 'valid UNION SELECT');

        $this->assertSame([], $rows);
        $this->assertEmpty($this->stub->queries());
    }

    /**
     * A table name with a hyphen must be rejected.
     */
    public function testGetDetailRejectsHyphenInTableName(): void
    {
        $mod  = new Permission_model();
        $rows = $mod->get_detail(1, 1, 'my-table');

        $this->assertSame([], $rows);
        $this->assertEmpty($this->stub->queries());
    }

    /**
     * A table name with a dot must be rejected (prevents cross-DB injection).
     */
    public function testGetDetailRejectsDotInTableName(): void
    {
        $mod  = new Permission_model();
        $rows = $mod->get_detail(1, 1, 'information_schema.tables');

        $this->assertSame([], $rows);
        $this->assertEmpty($this->stub->queries());
    }

    /**
     * A table name with a quote must be rejected.
     */
    public function testGetDetailRejectsSingleQuoteInTableName(): void
    {
        $mod  = new Permission_model();
        $rows = $mod->get_detail(1, 1, "users' OR '1'='1");

        $this->assertSame([], $rows);
        $this->assertEmpty($this->stub->queries());
    }

    /**
     * Underscore is valid (common in table names like my_plugin_items).
     */
    public function testGetDetailAcceptsUnderscoreInTableName(): void
    {
        $this->stub->addRowsResponse([]);

        $mod  = new Permission_model();
        $rows = $mod->get_detail(1, 1, 'plugin_items');

        // Guard passed — query was attempted (even if result is empty)
        $this->assertNotEmpty($this->stub->queries(), 'Underscore table name must reach the DB');
    }

    // =========================================================================
    // Menu_model::get_menus() — ORDER BY allowlist
    // =========================================================================

    /**
     * The default order value 'name' is in the allowlist.
     */
    public function testGetMenusDefaultOrderUsesName(): void
    {
        $this->stub->addRowsResponse([]);
        $mod = new Menu_model();
        $mod->get_menus();

        $sql = $this->stub->lastQuery();
        $this->assertStringContainsString('ORDER BY m.name', $sql, "'name' must appear in ORDER BY when default is used");
    }

    /**
     * Passing 'id' is explicitly allowed.
     */
    public function testGetMenusOrderByIdIsAllowed(): void
    {
        $this->stub->addRowsResponse([]);
        $mod = new Menu_model();
        $mod->get_menus(0, '', 'id');

        $sql = $this->stub->lastQuery();
        $this->assertStringContainsString('ORDER BY m.id', $sql, "'id' must appear in ORDER BY");
    }

    /**
     * An arbitrary string injection attempt falls back to 'name'.
     */
    public function testGetMenusInjectedOrderFallsBackToName(): void
    {
        $this->stub->addRowsResponse([]);
        $mod = new Menu_model();
        $mod->get_menus(0, '', '1; DROP TABLE menus; --');

        $sql = $this->stub->lastQuery();
        $this->assertStringContainsString('ORDER BY m.name', $sql, 'Injected ORDER BY value must be replaced with name');
        $this->assertStringNotContainsString('DROP', $sql, 'Injected SQL must not appear in the query');
    }

    /**
     * A UNION injection attempt in order falls back to 'name'.
     */
    public function testGetMenusUnionInjectionOrderFallsBackToName(): void
    {
        $this->stub->addRowsResponse([]);
        $mod = new Menu_model();
        $mod->get_menus(0, '', 'id UNION SELECT password FROM users');

        $sql = $this->stub->lastQuery();
        $this->assertStringContainsString('ORDER BY m.name', $sql);
        $this->assertStringNotContainsString('UNION', $sql);
    }

    /**
     * An empty string order falls back to 'name'.
     */
    public function testGetMenusEmptyOrderFallsBackToName(): void
    {
        $this->stub->addRowsResponse([]);
        $mod = new Menu_model();
        $mod->get_menus(0, '', '');

        $sql = $this->stub->lastQuery();
        $this->assertStringContainsString('ORDER BY m.name', $sql);
    }
}
