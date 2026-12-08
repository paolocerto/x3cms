<?php
/**
 * Integration tests for Page_model.
 *
 * Relies on seed data loaded by make test-schema.
 * Known seed facts for area 2, lang 'en':
 *   url='home'  deep=0  hidden=0  xon=1
 *   url='msg'   deep=1  hidden=1  xon=1
 *   url='map'   deep=1  hidden=0  xon=1
 *   url='search' etc.
 *
 * Methods that JOIN against uprivs/privs with $_SESSION['xuid']
 * (get_pages, get_content_by_id, insert_page, delete_page) are
 * intentionally not tested here — they require a full session context.
 *
 * Run with:
 *   make test-db
 *
 * @group db
 */

require_once __DIR__ . '/bootstrap_db.php';
require_once PATH . 'cms/models/Menu_model.php';
require_once PATH . 'cms/models/Page_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Page_model;
use X3CMS\X3db_driver;
use X3CMS\X4Core_core;

class PageModelTest extends TestCase
{
    private static Page_model $model;
    private static int        $homeId;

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

        // id_area=2 (public), lang='en'
        self::$model  = new Page_model(2, 'en');

        // Resolve the auto-increment id of the seeded 'home' page
        $home = self::$model->get_page('home');
        self::$homeId = (int) $home->id;
    }

    // ------------------------------------------------------------------
    // Constructor accessors
    // ------------------------------------------------------------------

    public function testGetIdAreaReturnsConstructorValue(): void
    {
        $this->assertSame(2, self::$model->get_id_area());
    }

    public function testGetLangReturnsConstructorValue(): void
    {
        $this->assertSame('en', self::$model->get_lang());
    }

    // ------------------------------------------------------------------
    // get_page()
    // ------------------------------------------------------------------

    public function testGetPageReturnsHomeRow(): void
    {
        $page = self::$model->get_page('home');
        $this->assertIsObject($page);
        $this->assertSame('home', $page->url);
        $this->assertSame('2',    (string) $page->id_area);
    }

    public function testGetPageJoinsAreaName(): void
    {
        $page = self::$model->get_page('home');
        $this->assertObjectHasProperty('area', $page);
        $this->assertSame('public', $page->area);
    }

    public function testGetPageReturnsFalseForUnknownUrl(): void
    {
        $page = self::$model->get_page('__no_such_page__');
        $this->assertFalse($page);
    }

    // ------------------------------------------------------------------
    // get_page_by_id()
    // ------------------------------------------------------------------

    public function testGetPageByIdReturnsCorrectRow(): void
    {
        $page = self::$model->get_page_by_id(self::$homeId);
        $this->assertIsObject($page);
        $this->assertSame('home', $page->url);
    }

    public function testGetPageByIdJoinsAreaName(): void
    {
        $page = self::$model->get_page_by_id(self::$homeId);
        $this->assertObjectHasProperty('area', $page);
    }

    // ------------------------------------------------------------------
    // exists()
    // ------------------------------------------------------------------

    public function testExistsReturnsTrueForSeededUrl(): void
    {
        $count = self::$model->exists('home');
        $this->assertGreaterThan(0, $count);
    }

    public function testExistsReturnsFalseForUnknownUrl(): void
    {
        $count = self::$model->exists('__no_such_page__');
        $this->assertSame(0, $count);
    }

    public function testExistsExcludesSelfOnUpdate(): void
    {
        // Passing the home page id means it won't count itself → 0
        $count = self::$model->exists('home', self::$homeId);
        $this->assertSame(0, $count);
    }

    // ------------------------------------------------------------------
    // get_from()
    // ------------------------------------------------------------------

    public function testGetFromReturnsParentDataForSubpage(): void
    {
        // 'msg' has xfrom='home', deep=1
        $row = self::$model->get_from('msg');
        $this->assertIsObject($row);
        $this->assertSame('home', $row->xfrom);
    }

    // ------------------------------------------------------------------
    // get_subpages() — home has no menu subpages in seed data
    // ------------------------------------------------------------------

    public function testGetSubpagesReturnsArrayForHomePage(): void
    {
        $rows = self::$model->get_subpages('home', 0);
        $this->assertIsArray($rows);
    }

    // ------------------------------------------------------------------
    // Base model methods on pages table via Page_model
    // ------------------------------------------------------------------

    public function testGetVarReturnsUrlForSeededPage(): void
    {
        $url = self::$model->get_var(self::$homeId, 'pages', 'url');
        $this->assertSame('home', $url);
    }

    public function testFindReturnsPageByCriteria(): void
    {
        $row = self::$model->find('pages', '*', ['url' => 'map', 'id_area' => 2, 'lang' => 'en']);
        $this->assertIsObject($row);
        $this->assertSame('map', $row->url);
    }
}
