<?php
/**
 * Integration tests for Context_model.
 *
 * Relies on seed data loaded by make test-schema.
 * Known seed facts for area 2, lang 'en':
 *   code=0  xkey='drafts'  name='drafts'
 *   code=1  xkey='pages'   name='pages'
 *   code=2  xkey='multi'   name='multipages'
 *
 * Methods that JOIN against uprivs / $_SESSION['xuid']
 * (get_contexts, get_codes, get_pages) are intentionally not tested here —
 * they require a full session context and belong in feature tests.
 *
 * Run with:
 *   make test-db
 *
 * @group db
 */

require_once __DIR__ . '/bootstrap_db.php';
require_once PATH . 'cms/models/Context_model.php';
require_once PATH . 'cms/models/Dictionary_model.php'; // needed by check_dictionary

use PHPUnit\Framework\TestCase;
use X3CMS\Context_model;
use X3CMS\X3db_driver;
use X3CMS\X4Core_core;

class ContextModelTest extends TestCase
{
    private static Context_model $model;

    public static function setUpBeforeClass(): void
    {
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
        X3db_driver::$instances = [];
        self::$model = new Context_model();
    }

    // ------------------------------------------------------------------
    // get_by_code()
    // ------------------------------------------------------------------

    public function testGetByCodeReturnsSeededDraftsContext(): void
    {
        // code=0, id_area=2, lang='en' → xkey='drafts'
        $ctx = self::$model->get_by_code(2, 'en', 0);
        $this->assertIsObject($ctx);
        $this->assertSame('drafts', $ctx->xkey);
    }

    public function testGetByCodeReturnsSeededPagesContext(): void
    {
        $ctx = self::$model->get_by_code(2, 'en', 1);
        $this->assertIsObject($ctx);
        $this->assertSame('pages', $ctx->xkey);
    }

    // ------------------------------------------------------------------
    // exists()
    // ------------------------------------------------------------------

    public function testExistsReturnsTrueForSeededDraftsContext(): void
    {
        $count = self::$model->exists([
            'id_area' => 2,
            'lang'    => 'en',
            'xkey'    => 'drafts',
        ]);
        $this->assertGreaterThan(0, $count);
    }

    public function testExistsReturnsFalseForUnknownKey(): void
    {
        $count = self::$model->exists([
            'id_area' => 2,
            'lang'    => 'en',
            'xkey'    => '__no_such_key__',
        ]);
        $this->assertSame(0, $count);
    }

    public function testExistsExcludesSelfOnUpdate(): void
    {
        // Resolve the id of the seeded drafts context.
        $id = (int) self::$model->find('contexts', 'id', [
            'id_area' => 2,
            'lang'    => 'en',
            'xkey'    => 'drafts',
        ]);
        $this->assertGreaterThan(0, $id);

        $count = self::$model->exists([
            'id_area' => 2,
            'lang'    => 'en',
            'xkey'    => 'drafts',
        ], $id);
        $this->assertSame(0, $count);
    }

    // ------------------------------------------------------------------
    // get_max_code()
    // ------------------------------------------------------------------

    public function testGetMaxCodeReturnsAnInteger(): void
    {
        $max = self::$model->get_max_code(2, 'en');
        $this->assertIsInt($max);
        $this->assertGreaterThanOrEqual(0, $max);
    }

    public function testGetMaxCodeIsAtLeastTwo(): void
    {
        // Seed has codes 0, 1, 2 for area 2 lang 'en'
        $max = self::$model->get_max_code(2, 'en');
        $this->assertGreaterThanOrEqual(2, $max);
    }

    public function testGetMaxCodeReturnsZeroForNonExistentArea(): void
    {
        // MAX(code) on empty result set returns NULL → (int) null = 0
        $max = self::$model->get_max_code(99999, 'en');
        $this->assertSame(0, $max);
    }

    // ------------------------------------------------------------------
    // insert / delete via base model (verifies basic CRUD)
    // ------------------------------------------------------------------

    public function testInsertContextCreatesRow(): array
    {
        [$id, $affected] = self::$model->insert([
            'id_area' => 2,
            'lang'    => 'en',
            'xkey'    => '_test_context',
            'code'    => 99,
            'name'    => 'Test context',
            'xlock'   => 0,
            'xon'     => 1,
        ]);

        $this->assertGreaterThan(0, $id);
        $this->assertSame(1, $affected);

        return ['id' => $id];
    }

    /**
     * @depends testInsertContextCreatesRow
     */
    public function testDeleteContextRemovesRow(array $ctx): void
    {
        [$id, $affected] = self::$model->delete($ctx['id']);
        $this->assertSame($ctx['id'], $id);
        $this->assertSame(1, $affected);

        $row = self::$model->get_by_id($ctx['id']);
        $this->assertFalse($row);
    }
}
