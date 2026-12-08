<?php
/**
 * Integration tests for Language_model.
 *
 * Relies on seed data loaded by make test-schema.
 * Known seed facts:
 *   - languages table has:  code='en', language='english', rtl=0
 *                           code='it', language='italiano', rtl=0
 *   - alang table has area 2 with both 'en' and 'it'
 *
 * Methods that JOIN against uprivs / $_SESSION['xuid']
 * (get_languages, get_seo_data) are intentionally not tested here —
 * they require a full session context and belong in feature tests.
 *
 * Run with:
 *   make test-db
 *
 * @group db
 */

require_once __DIR__ . '/bootstrap_db.php';
require_once PATH . 'cms/models/Language_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Language_model;
use X3CMS\X3db_driver;
use X3CMS\X4Core_core;

class LanguageModelTest extends TestCase
{
    private static Language_model $model;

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
        self::$model = new Language_model();
    }

    // ------------------------------------------------------------------
    // get_language_by_code()
    // ------------------------------------------------------------------

    public function testGetLanguageByCodeReturnsObjectForEnglish(): void
    {
        $lang = self::$model->get_language_by_code('en');
        $this->assertIsObject($lang);
        $this->assertObjectHasProperty('language', $lang);
        $this->assertSame('english', $lang->language);
    }

    public function testGetLanguageByCodeRtlIsZeroForEnglish(): void
    {
        $lang = self::$model->get_language_by_code('en');
        $this->assertSame(0, (int) $lang->rtl);
    }

    public function testGetLanguageByCodeReturnsObjectForItaliano(): void
    {
        $lang = self::$model->get_language_by_code('it');
        $this->assertIsObject($lang);
        $this->assertSame('italiano', $lang->language);
    }

    // ------------------------------------------------------------------
    // rtl()
    // ------------------------------------------------------------------

    public function testRtlReturnsFalseForEnglish(): void
    {
        $this->assertSame(0, self::$model->rtl('en'));
    }

    public function testRtlReturnsFalseForItaliano(): void
    {
        $this->assertSame(0, self::$model->rtl('it'));
    }

    public function testRtlReturnsZeroForUnknownCode(): void
    {
        // query_var returns null for no rows; (int) null = 0
        $this->assertSame(0, self::$model->rtl('xx'));
    }

    // ------------------------------------------------------------------
    // exists()
    // ------------------------------------------------------------------

    public function testExistsReturnsTrueForSeededEnglish(): void
    {
        $count = self::$model->exists(['language' => 'english', 'code' => 'en']);
        $this->assertGreaterThan(0, $count);
    }

    public function testExistsMatchesOnLanguageAlone(): void
    {
        // Existing language name, non-existent code → OR-match still finds it.
        $count = self::$model->exists(['language' => 'english', 'code' => '__xx__']);
        $this->assertGreaterThan(0, $count);
    }

    public function testExistsMatchesOnCodeAlone(): void
    {
        $count = self::$model->exists(['language' => '__none__', 'code' => 'en']);
        $this->assertGreaterThan(0, $count);
    }

    public function testExistsReturnsFalseForUnknownLanguage(): void
    {
        $count = self::$model->exists(['language' => '__none__', 'code' => 'xx']);
        $this->assertSame(0, $count);
    }

    public function testExistsExcludesSelfOnUpdate(): void
    {
        // Resolve the auto-increment id of the seeded 'en' row.
        $id = (int) self::$model->find('languages', 'id', ['code' => 'en']);
        $this->assertGreaterThan(0, $id);

        // Passing that id means the row doesn't count itself → no conflict.
        $count = self::$model->exists(['language' => 'english', 'code' => 'en'], $id);
        $this->assertSame(0, $count);
    }

    // ------------------------------------------------------------------
    // get_alang_array()
    // ------------------------------------------------------------------

    public function testGetAlangArrayReturnsEnglishForArea2(): void
    {
        $codes = self::$model->get_alang_array(2);
        $this->assertIsArray($codes);
        $this->assertContains('en', $codes);
    }

    public function testGetAlangArrayReturnsItalianForArea2(): void
    {
        $codes = self::$model->get_alang_array(2);
        $this->assertContains('it', $codes);
    }

    public function testGetAlangArrayReturnsEmptyForNonExistentArea(): void
    {
        $codes = self::$model->get_alang_array(99999);
        $this->assertSame([], $codes);
    }
}
