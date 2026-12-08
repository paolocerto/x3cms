<?php
/**
 * Additional bootstrap for @group db integration tests.
 *
 * Included by the integration test cases themselves (not by phpunit.xml directly)
 * so that unit tests never try to connect to a database.
 *
 * DB credentials are read from environment variables, which are set in
 * docker-compose.yml for local development and in CI secrets for pipelines.
 *
 * Usage in an integration test:
 *
 *   require_once __DIR__ . '/../Integration/bootstrap_db.php';
 *
 *   class MyModelTest extends TestCase
 *   {
 *       protected static PDO $pdo;
 *
 *       public static function setUpBeforeClass(): void
 *       {
 *           self::$pdo = IntegrationBootstrap::pdo();
 *       }
 *   }
 */

// Load CMS classes needed by the driver and integration tests.
// ROOT and PATH constants are already defined by tests/bootstrap.php (loaded by PHPUnit).
// X4Container_core must be loaded first because X4Core_core declares it as a typed static property.
require_once PATH.'system/core/X4Container_core.php';
require_once PATH.'system/core/X4Core_core.php';
require_once PATH.'system/core/X4Model_core.php';   // contains X3db_driver base class
require_once PATH.'system/drivers/X4mysql_driver.php';

class IntegrationBootstrap
{
    private static ?PDO $pdo = null;

    /**
     * Returns a shared PDO connection for the test database.
     * Throws a clear error if the env vars are missing.
     */
    public static function pdo(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '33060';
        $name = getenv('DB_NAME') ?: 'x3cms_test';
        $user = getenv('DB_USER') ?: 'x3test';
        $pass = getenv('DB_PASS') ?: 'x3test';

        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

        try {
            self::$pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException(
                "Integration test DB connection failed.\n" .
                "Make sure the mysql container is running: make up\n" .
                "Original error: " . $e->getMessage()
            );
        }

        return self::$pdo;
    }

    /**
     * Convenience: run a SQL file against the test database.
     * Useful for loading the schema before a test suite runs.
     */
    public static function loadSqlFile(string $path): void
    {
        $sql = file_get_contents($path);
        // Use the same naive splitter as the CMS installer
        $statements = array_filter(
            array_map('trim', explode(';', $sql)),
            fn($s) => !empty($s) && !str_starts_with($s, '--')
        );
        $pdo = self::pdo();
        foreach ($statements as $stmt) {
            $pdo->exec($stmt);
        }
    }
}
