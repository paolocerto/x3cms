<?php
/**
 * Integration tests for X4pgsql_driver.
 *
 * Exercises the driver directly — no model layer involved — so the tests
 * remain fast and independent of CMS schema migrations.
 *
 * A small scratch table (pgsql_driver_test) is created in setUpBeforeClass()
 * and dropped in tearDownAfterClass(), so the test leaves no permanent state.
 *
 * Prerequisites:
 *   make up                  (starts the postgres container)
 *   No make test-schema-pgsql required — this test manages its own table.
 *
 * @group pgsql
 */

require_once __DIR__ . '/bootstrap_db_pgsql.php';

use PHPUnit\Framework\TestCase;
use X3CMS\X3db_driver;
use X3CMS\X4pgsql_driver;

class PgsqlDriverTest extends TestCase
{
    private static X4pgsql_driver $drv;
    private static PDO            $pdo;

    private const TABLE = 'pgsql_driver_test';

    // -------------------------------------------------------------------------
    // Lifecycle
    // -------------------------------------------------------------------------

    public static function setUpBeforeClass(): void
    {
        PgsqlBootstrap::primeDriver();
        self::$pdo = PgsqlBootstrap::pdo();

        // Create a minimal scratch table
        self::$pdo->exec('DROP TABLE IF EXISTS ' . self::TABLE);
        self::$pdo->exec(
            'CREATE TABLE ' . self::TABLE . ' (
                id      SERIAL PRIMARY KEY,
                name    VARCHAR(128) NOT NULL,
                score   SMALLINT     NOT NULL DEFAULT 0
            )'
        );

        self::$drv = new X4pgsql_driver('default');
    }

    public static function tearDownAfterClass(): void
    {
        self::$pdo->exec('DROP TABLE IF EXISTS ' . self::TABLE);
        // Reset the driver singleton so other test suites get a clean slate
        $ref = new ReflectionProperty(X3db_driver::class, 'instances');
        $ref->setAccessible(true);
        $ref->setValue(null, []);
    }

    protected function setUp(): void
    {
        // Wipe rows before each test for isolation
        self::$pdo->exec('TRUNCATE TABLE ' . self::TABLE . ' RESTART IDENTITY');
    }

    // -------------------------------------------------------------------------
    // connect / basic query
    // -------------------------------------------------------------------------

    public function test_connect_returns_rows(): void
    {
        // query() on an empty table returns an empty array
        $rows = self::$drv->query('SELECT * FROM ' . self::TABLE);
        $this->assertIsArray($rows);
        $this->assertCount(0, $rows);
    }

    public function test_query_returns_stdclass_objects(): void
    {
        self::$pdo->exec("INSERT INTO " . self::TABLE . " (name, score) VALUES ('alpha', 10)");

        $rows = self::$drv->query('SELECT * FROM ' . self::TABLE);
        $this->assertCount(1, $rows);
        $this->assertInstanceOf(stdClass::class, $rows[0]);
        $this->assertSame('alpha', $rows[0]->name);
        $this->assertEquals(10, $rows[0]->score);
    }

    public function test_query_empty_sql_returns_empty_array(): void
    {
        $this->assertSame([], self::$drv->query(''));
    }

    // -------------------------------------------------------------------------
    // query_row
    // -------------------------------------------------------------------------

    public function test_query_row_returns_first_row(): void
    {
        self::$pdo->exec("INSERT INTO " . self::TABLE . " (name, score) VALUES ('beta', 20), ('gamma', 30)");

        $row = self::$drv->query_row('SELECT * FROM ' . self::TABLE . ' ORDER BY id');
        $this->assertInstanceOf(stdClass::class, $row);
        $this->assertSame('beta', $row->name);
    }

    public function test_query_row_returns_false_on_no_result(): void
    {
        $row = self::$drv->query_row('SELECT * FROM ' . self::TABLE . ' WHERE id = 9999');
        $this->assertFalse($row);
    }

    public function test_query_row_empty_sql_returns_false(): void
    {
        $this->assertFalse(self::$drv->query_row(''));
    }

    // -------------------------------------------------------------------------
    // query_var
    // -------------------------------------------------------------------------

    public function test_query_var_returns_scalar(): void
    {
        self::$pdo->exec("INSERT INTO " . self::TABLE . " (name, score) VALUES ('delta', 5), ('epsilon', 15)");

        $count = self::$drv->query_var('SELECT COUNT(*) FROM ' . self::TABLE);
        $this->assertEquals(2, (int) $count);
    }

    public function test_query_var_empty_sql_returns_false(): void
    {
        $this->assertFalse(self::$drv->query_var(''));
    }

    // -------------------------------------------------------------------------
    // single_exec — INSERT
    // -------------------------------------------------------------------------

    public function test_single_exec_insert_returns_new_id(): void
    {
        [$id, $affected] = self::$drv->single_exec(
            "INSERT INTO " . self::TABLE . " (name, score) VALUES ('zeta', 99)",
            'insert'
        );

        $this->assertGreaterThan(0, $id, 'lastInsertId should be > 0');
        $this->assertSame(1, $affected);
    }

    public function test_single_exec_insert_id_increments(): void
    {
        [$id1] = self::$drv->single_exec(
            "INSERT INTO " . self::TABLE . " (name) VALUES ('row1')",
            'insert'
        );
        [$id2] = self::$drv->single_exec(
            "INSERT INTO " . self::TABLE . " (name) VALUES ('row2')",
            'insert'
        );

        $this->assertGreaterThan($id1, $id2);
    }

    // -------------------------------------------------------------------------
    // single_exec — UPDATE
    // -------------------------------------------------------------------------

    public function test_single_exec_update_returns_affected_count(): void
    {
        self::$pdo->exec("INSERT INTO " . self::TABLE . " (name, score) VALUES ('eta', 1), ('theta', 1)");

        [, $affected] = self::$drv->single_exec(
            "UPDATE " . self::TABLE . " SET score = 42 WHERE score = 1",
            'update'
        );

        $this->assertSame(2, $affected);
    }

    // -------------------------------------------------------------------------
    // single_exec — DELETE
    // -------------------------------------------------------------------------

    public function test_single_exec_delete_returns_affected_count(): void
    {
        self::$pdo->exec("INSERT INTO " . self::TABLE . " (name) VALUES ('iota'), ('kappa')");

        [, $affected] = self::$drv->single_exec(
            "DELETE FROM " . self::TABLE,
            'delete'
        );

        $this->assertSame(2, $affected);
    }

    // -------------------------------------------------------------------------
    // multi_exec
    // -------------------------------------------------------------------------

    public function test_multi_exec_runs_all_statements_in_transaction(): void
    {
        $sql = [
            "INSERT INTO " . self::TABLE . " (name, score) VALUES ('lambda', 10)",
            "INSERT INTO " . self::TABLE . " (name, score) VALUES ('mu', 20)",
            "UPDATE " . self::TABLE . " SET score = score + 5",
        ];

        [, $affected] = self::$drv->multi_exec($sql);

        // 2 inserts (1 row each) + 1 update (2 rows) = 4
        $this->assertSame(4, $affected);

        $rows = self::$drv->query('SELECT score FROM ' . self::TABLE . ' ORDER BY id');
        $this->assertEquals([15, 25], array_column($rows, 'score'));
    }

    public function test_multi_exec_empty_array_returns_zero(): void
    {
        $this->assertSame([0, 0], self::$drv->multi_exec([]));
    }

    // -------------------------------------------------------------------------
    // escape
    // -------------------------------------------------------------------------

    public function test_escape_quotes_string(): void
    {
        $escaped = self::$drv->escape("O'Brien");
        // PDO::quote() wraps in single quotes and escapes the apostrophe
        $this->assertStringContainsString("O", $escaped);
        $this->assertStringStartsWith("'", $escaped);
        $this->assertStringEndsWith("'", $escaped);
    }

    public function test_escape_trims_whitespace(): void
    {
        $escaped = self::$drv->escape("  hello  ");
        $this->assertStringContainsString('hello', $escaped);
        $this->assertStringNotContainsString('  ', $escaped);
    }

    // -------------------------------------------------------------------------
    // query log
    // -------------------------------------------------------------------------

    public function test_queries_counter_increments(): void
    {
        $before = X3db_driver::$queries;
        self::$drv->query('SELECT 1');
        self::$drv->query('SELECT 2');
        $this->assertSame($before + 2, X3db_driver::$queries);
    }

    public function test_last_query_reflects_most_recent_sql(): void
    {
        $sql = 'SELECT * FROM ' . self::TABLE . ' LIMIT 1';
        self::$drv->query($sql);
        $this->assertSame($sql, self::$drv->last_query());
    }

    // -------------------------------------------------------------------------
    // get_attribute
    // -------------------------------------------------------------------------

    public function test_get_attribute_returns_string(): void
    {
        $ver = self::$drv->get_attribute('SERVER_VERSION');
        $this->assertNotEmpty($ver);
    }
}
