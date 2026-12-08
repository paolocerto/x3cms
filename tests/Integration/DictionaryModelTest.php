<?php
/**
 * Integration tests for Dictionary_model.
 *
 * Relies on seed data loaded by make test-schema.
 * Known seed facts used by these tests:
 *   - lang='en', area='admin', what='groups', xkey='X4_GET_BY_KEY' exists
 *   - lang='it', area='admin' entries exist
 *
 * Run with:
 *   make test-db
 *
 * @group db
 */

require_once __DIR__ . '/bootstrap_db.php';
require_once PATH . 'cms/models/Dictionary_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Dictionary_model;
use X3CMS\X3db_driver;
use X3CMS\X4Core_core;

class DictionaryModelTest extends TestCase
{
    private static Dictionary_model $model;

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
        self::$model = new Dictionary_model();
    }

    // ------------------------------------------------------------------
    // get_keys()
    // ------------------------------------------------------------------

    public function testGetKeysReturnsDistinctWhats(): void
    {
        $rows = self::$model->get_keys('en', 'admin');
        $this->assertIsArray($rows);
        $this->assertNotEmpty($rows);
        $this->assertObjectHasProperty('what', $rows[0]);
    }

    public function testGetKeysForUnknownAreaReturnsEmpty(): void
    {
        $rows = self::$model->get_keys('en', '__no_such_area__');
        $this->assertSame([], $rows);
    }

    // ------------------------------------------------------------------
    // get_areas()
    // ------------------------------------------------------------------

    public function testGetAreasIncludesAdminArea(): void
    {
        $rows  = self::$model->get_areas('en');
        $areas = array_column($rows, 'area');
        $this->assertContains('admin', $areas);
    }

    public function testGetAreasForUnknownLangReturnsEmpty(): void
    {
        $rows = self::$model->get_areas('xx');
        $this->assertSame([], $rows);
    }

    // ------------------------------------------------------------------
    // get_sections()
    // ------------------------------------------------------------------

    public function testGetSectionsReturnsWhatsForKnownAreaAndLang(): void
    {
        $rows = self::$model->get_sections('en', 'admin');
        $this->assertIsArray($rows);
        $this->assertNotEmpty($rows);
        $this->assertObjectHasProperty('what', $rows[0]);
    }

    // ------------------------------------------------------------------
    // get_section_options()
    // ------------------------------------------------------------------

    public function testGetSectionOptionsReturnsObjects(): void
    {
        $rows = self::$model->get_section_options();
        $this->assertIsArray($rows);
        $this->assertNotEmpty($rows);
        $this->assertIsObject($rows[0]);
    }

    // ------------------------------------------------------------------
    // exists()
    // ------------------------------------------------------------------

    public function testExistsReturnsTrueForSeededWord(): void
    {
        $count = self::$model->exists(0, [
            'area' => 'admin',
            'lang' => 'en',
            'what' => 'groups',
            'xkey' => 'X4_GET_BY_KEY',
        ]);
        $this->assertGreaterThan(0, $count);
    }

    public function testExistsReturnsFalseForUnknownWord(): void
    {
        $count = self::$model->exists(0, [
            'area' => 'admin',
            'lang' => 'en',
            'what' => 'groups',
            'xkey' => '__NO_SUCH_KEY__',
        ]);
        $this->assertSame(0, $count);
    }

    // ------------------------------------------------------------------
    // insert / exists (self-exclude) / delete via base model
    // ------------------------------------------------------------------

    public function testInsertWordAndVerifyExists(): array
    {
        [$id, $affected] = self::$model->insert([
            'lang'  => 'en',
            'area'  => 'admin',
            'what'  => '_test_section',
            'xkey'  => '_TEST_KEY',
            'xval'  => 'Test value',
            'xlock' => 0,
            'xon'   => 1,
        ]);

        $this->assertGreaterThan(0, $id);
        $this->assertSame(1, $affected);

        return ['id' => $id];
    }

    /**
     * @depends testInsertWordAndVerifyExists
     */
    public function testExistsExcludesSelfById(array $ctx): array
    {
        // The same key exists but we exclude our own row → count = 0
        $count = self::$model->exists($ctx['id'], [
            'area' => 'admin',
            'lang' => 'en',
            'what' => '_test_section',
            'xkey' => '_TEST_KEY',
        ]);
        $this->assertSame(0, $count);

        return $ctx;
    }

    /**
     * @depends testExistsExcludesSelfById
     */
    public function testDeleteInsertedWord(array $ctx): void
    {
        [$id, $affected] = self::$model->delete($ctx['id']);
        $this->assertSame(1, $affected);
        $this->assertSame($ctx['id'], $id);
    }

    // ------------------------------------------------------------------
    // remove_duplicates()
    // ------------------------------------------------------------------

    public function testRemoveDuplicatesRunsWithoutError(): void
    {
        // Just verify it executes without throwing; result is [0, n_affected]
        $result = self::$model->remove_duplicates();
        $this->assertIsArray($result);
    }
}
