<?php
/**
 * Integration tests for User_model.
 *
 * Relies on seed data loaded by make test-schema.
 * Known seed facts:
 *   - One user exists: id=1, username='ZZZAUSER', mail='ZZZAMAIL'
 *   - Levels table is seeded (Reader, Writer, …)
 *
 * Methods that JOIN against uprivs / privs with $_SESSION['xuid']
 * (get_user_by_id, get_users) are intentionally not tested here —
 * they require a full session context and belong in feature tests.
 *
 * Run with:
 *   make test-db
 *
 * @group db
 */

require_once __DIR__ . '/bootstrap_db.php';
require_once PATH . 'cms/models/User_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\User_model;
use X3CMS\X3db_driver;
use X3CMS\X4Core_core;

class UserModelTest extends TestCase
{
    private static User_model $model;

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
        self::$model = new User_model();
    }

    // ------------------------------------------------------------------
    // get_levels()
    // ------------------------------------------------------------------

    public function testGetLevelsReturnsSeededLevels(): void
    {
        $rows = self::$model->get_levels();
        $this->assertIsArray($rows);
        $this->assertGreaterThanOrEqual(2, count($rows));
        $this->assertObjectHasProperty('name', $rows[0]);
    }

    public function testGetLevelsFirstLevelIsReader(): void
    {
        $rows = self::$model->get_levels();
        $this->assertSame('Reader', $rows[0]->name);
    }

    // ------------------------------------------------------------------
    // exists()
    // ------------------------------------------------------------------

    public function testExistsReturnsTrueForSeededUser(): void
    {
        $count = self::$model->exists('ZZZAUSER', 'ZZZAMAIL');
        $this->assertGreaterThan(0, $count);
    }

    public function testExistsMatchesOnUsernameAlone(): void
    {
        // Existing username, different (non-existent) mail → still finds a conflict
        $count = self::$model->exists('ZZZAUSER', '__no_mail__');
        $this->assertGreaterThan(0, $count);
    }

    public function testExistsMatchesOnMailAlone(): void
    {
        // Different (non-existent) username, existing mail → still finds a conflict
        $count = self::$model->exists('__no_user__', 'ZZZAMAIL');
        $this->assertGreaterThan(0, $count);
    }

    public function testExistsReturnsFalseForUnknownUser(): void
    {
        $count = self::$model->exists('__no_user__', '__no_mail__');
        $this->assertSame(0, $count);
    }

    public function testExistsExcludesSelfOnUpdate(): void
    {
        // Passing id=1 excludes the seeded user → no conflict
        $count = self::$model->exists('ZZZAUSER', 'ZZZAMAIL', 1);
        $this->assertSame(0, $count);
    }

    // ------------------------------------------------------------------
    // insert / update / delete via base model
    // ------------------------------------------------------------------

    public function testInsertUserCreatesRow(): array
    {
        [$id, $affected] = self::$model->insert([
            'id_group'    => 1,
            'lang'        => 'en',
            'username'    => '_test_user',
            'password'    => sha1('testpass'),
            'description' => 'Integration test user',
            'mail'        => '_test@example.com',
            'phone'       => '',
            'last_in'     => date('Y-m-d H:i:s'),
            'level'       => 1,
            'hidden'      => 1,
            'hashkey'     => '',
            'xlock'       => 0,
            'xon'         => 1,
        ]);

        $this->assertGreaterThan(0, $id);
        $this->assertSame(1, $affected);

        return ['id' => $id];
    }

    /**
     * @depends testInsertUserCreatesRow
     */
    public function testUpdateUserModifiesRow(array $ctx): array
    {
        [$id, $affected] = self::$model->update($ctx['id'], ['description' => 'Updated description']);

        $this->assertSame($ctx['id'], $id);
        $this->assertSame(1, $affected);

        $row = self::$model->get_by_id($ctx['id']);
        $this->assertSame('Updated description', $row->description);

        return $ctx;
    }

    /**
     * @depends testUpdateUserModifiesRow
     */
    public function testDeleteUserRemovesRow(array $ctx): void
    {
        [$id, $affected] = self::$model->delete($ctx['id']);

        $this->assertSame($ctx['id'], $id);
        $this->assertSame(1, $affected);

        $row = self::$model->get_by_id($ctx['id']);
        $this->assertFalse($row);
    }
}
