<?php
use X3CMS\X4Core_core;

/**
 * Bootstrap for @group pgsql PostgreSQL integration tests.
 *
 * Mirrors bootstrap_db.php but targets the PostgreSQL container.
 * Credentials are read from environment variables set in docker-compose.yml:
 *
 *   PG_HOST  (default: 127.0.0.1)
 *   PG_PORT  (default: 54320  — host-side mapped port; 5432 inside Docker)
 *   PG_NAME  (default: x3cms_test)
 *   PG_USER  (default: x3test)
 *   PG_PASS  (default: x3test)
 *
 * Usage in a test:
 *
 *   require_once __DIR__ . '/bootstrap_db_pgsql.php';
 *
 *   class MyTest extends TestCase
 *   {
 *       public static function setUpBeforeClass(): void
 *       {
 *           PgsqlBootstrap::primeDriver();   // wires X4Core_core::$db['default']
 *       }
 *   }
 */

require_once PATH . 'system/core/X4Container_core.php';
require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'system/drivers/X4pgsql_driver.php';

class PgsqlBootstrap
{
    private static ?PDO $pdo = null;

    /**
     * Returns a shared raw PDO connection for schema setup / teardown.
     */
    public static function pdo(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $host = getenv('PG_HOST') ?: '127.0.0.1';
        $port = getenv('PG_PORT') ?: '54320';
        $name = getenv('PG_NAME') ?: 'x3cms_test';
        $user = getenv('PG_USER') ?: 'x3test';
        $pass = getenv('PG_PASS') ?: 'x3test';

        $dsn = "pgsql:host={$host};port={$port};dbname={$name}";

        try {
            self::$pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException(
                "PostgreSQL integration test DB connection failed.\n" .
                "Make sure the postgres container is running: make up\n" .
                "Original error: " . $e->getMessage()
            );
        }

        return self::$pdo;
    }

    /**
     * Wires X4Core_core::$db['default'] so X4pgsql_driver can connect.
     * Call this in setUpBeforeClass() before constructing any model or driver.
     */
    public static function primeDriver(): void
    {
        $host = getenv('PG_HOST') ?: '127.0.0.1';
        $port = (int)(getenv('PG_PORT') ?: '54320');
        $name = getenv('PG_NAME') ?: 'x3cms_test';
        $user = getenv('PG_USER') ?: 'x3test';
        $pass = getenv('PG_PASS') ?: 'x3test';

        X4Core_core::$db['default'] = [
            'db_type' => 'pgsql',
            'db_host' => $host,
            'db_port' => $port,
            'db_name' => $name,
            'db_user' => $user,
            'db_pass' => $pass,
            'charset' => 'UTF8',
        ];
    }

    /**
     * Executes a SQL file against the test database.
     * Splits on semicolons; ignores blank/comment-only segments.
     */
    public static function loadSqlFile(string $path): void
    {
        $sql = file_get_contents($path);
        $statements = array_filter(
            array_map('trim', explode(';', $sql)),
            fn($s) => !empty($s) && !preg_match('/^(--)/', $s)
        );
        $pdo = self::pdo();
        foreach ($statements as $stmt) {
            $pdo->exec($stmt);
        }
    }
}
