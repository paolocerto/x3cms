<?php
/**
 * Integration tests for X4mysql_driver and X4Model_core.
 *
 * These tests need a running MySQL container — start it with:
 *   make up
 *
 * Run this group with:
 *   make test-db
 *
 * @group db
 */

require_once __DIR__ . '/bootstrap_db.php';

use PHPUnit\Framework\TestCase;
use X3CMS\X3db_driver;
use X3CMS\X4Core_core;
use X3CMS\X4mysql_driver;

class DriverTest extends TestCase
{
    private static PDO $pdo;

    // ------------------------------------------------------------------
    // Shared setup: connect and create a throw-away test table
    // ------------------------------------------------------------------

    public static function setUpBeforeClass(): void
    {
        self::$pdo = IntegrationBootstrap::pdo();

        // Temporary table scoped to this test run
        self::$pdo->exec('DROP TABLE IF EXISTS _test_items');
        self::$pdo->exec('
            CREATE TABLE _test_items (
                id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                updated DATETIME NOT NULL,
                name    VARCHAR(128) NOT NULL,
                xon     TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ');
    }

    public static function tearDownAfterClass(): void
    {
        self::$pdo->exec('DROP TABLE IF EXISTS _test_items');
    }

    // ------------------------------------------------------------------
    // Helper: get a fresh driver instance pointing at the test DB
    // ------------------------------------------------------------------
    private function driver(): X4mysql_driver
    {
        // Inject test DB config into X4Core_core so the driver can connect
        X4Core_core::$db['default'] = [
            'db_type'    => 'mysql',
            'db_name'    => getenv('DB_NAME') ?: 'x3cms_test',
            'db_host'    => getenv('DB_HOST') ?: '127.0.0.1',
            'db_socket'  => '',
            'db_user'    => getenv('DB_USER') ?: 'x3test',
            'db_pass'    => getenv('DB_PASS') ?: 'x3test',
            'persistent' => false,
            'charset'    => 'utf8mb4',
        ];

        // Force a fresh instance (clear singleton cache)
        X3db_driver::$instances = [];

        return X3db_driver::instance('default');
    }

    // ------------------------------------------------------------------
    // Tests
    // ------------------------------------------------------------------

    public function testConnectionSucceeds(): void
    {
        $driver = $this->driver();
        $result = $driver->query_var('SELECT 1');
        $this->assertSame('1', (string) $result);
    }

    public function testInsertAndQueryRow(): void
    {
        $driver = $this->driver();
        $driver->single_exec(
            "INSERT INTO _test_items (updated, name, xon) VALUES (NOW(), 'alpha', 1)",
            'insert'
        );

        $row = $driver->query_row('SELECT * FROM _test_items WHERE name = ' . $driver->escape('alpha'));
        $this->assertSame('alpha', $row->name);
    }

    public function testQueryReturnsAllRows(): void
    {
        $driver = $this->driver();
        $driver->single_exec("INSERT INTO _test_items (updated, name, xon) VALUES (NOW(), 'beta', 1)", 'insert');
        $driver->single_exec("INSERT INTO _test_items (updated, name, xon) VALUES (NOW(), 'gamma', 1)", 'insert');

        $rows = $driver->query('SELECT * FROM _test_items ORDER BY id ASC');
        $this->assertIsArray($rows);
        $this->assertGreaterThanOrEqual(2, count($rows));
    }

    public function testQueryRowAppendsLimitAutomatically(): void
    {
        // query_row() must add LIMIT 0,1 when not present
        // Verify it returns a single object, not an array
        $driver = $this->driver();
        $result = $driver->query_row('SELECT * FROM _test_items');
        $this->assertIsObject($result);
    }

    public function testSingleExecUpdateReturnsAffectedRows(): void
    {
        $driver = $this->driver();
        [$id, $affected] = $driver->single_exec(
            "UPDATE _test_items SET name = 'alpha_updated' WHERE name = 'alpha'",
            'update'
        );
        $this->assertSame(1, $affected);

        $row = $driver->query_row("SELECT * FROM _test_items WHERE name = 'alpha_updated'");
        $this->assertSame('alpha_updated', $row->name);
    }

    public function testEscapePreventsInjection(): void
    {
        $driver   = $this->driver();
        $evil     = "'; DROP TABLE _test_items; --";
        $escaped  = $driver->escape($evil);

        // The escaped value must be safely quoted — no row should be found
        $result = $driver->query_row('SELECT * FROM _test_items WHERE name = ' . $escaped);
        $this->assertFalse($result);
    }

    public function testMultiExecRunsAllStatementsInTransaction(): void
    {
        $driver = $this->driver();
        $sql = [
            "INSERT INTO _test_items (updated, name, xon) VALUES (NOW(), 'tx1', 1)",
            "INSERT INTO _test_items (updated, name, xon) VALUES (NOW(), 'tx2', 1)",
        ];
        [$id, $affected] = $driver->multi_exec($sql);
        $this->assertSame(2, $affected);
    }
}
