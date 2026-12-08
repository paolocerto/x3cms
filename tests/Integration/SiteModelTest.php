<?php
/**
 * Integration tests for Site_model.
 *
 * Relies on seed data loaded by make test-schema.
 * Known seed facts:
 *   - sites table has id=1, domain='ZZZDOMAIN'
 *   - param table has rows for id_area=1, xrif='site'
 *     (notices, debug, devel, logs, memo, messages, tasks, …)
 *
 * get_items() uses _DOMAIN_ constant which is not defined in the test
 * environment, so that method is not tested here.
 *
 * Run with:
 *   make test-db
 *
 * @group db
 */

require_once __DIR__ . '/bootstrap_db.php';
require_once PATH . 'cms/models/Site_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Site_model;
use X3CMS\X3db_driver;
use X3CMS\X4Core_core;

class SiteModelTest extends TestCase
{
    private static Site_model $model;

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
        self::$model = new Site_model();
    }

    // ------------------------------------------------------------------
    // Base model: get_by_id()
    // ------------------------------------------------------------------

    public function testGetByIdReturnsSite1(): void
    {
        $site = self::$model->get_by_id(1);
        $this->assertIsObject($site);
        $this->assertObjectHasProperty('domain', $site);
        $this->assertSame('ZZZDOMAIN', $site->domain);
    }

    public function testGetByIdReturnsFalseForMissingId(): void
    {
        $site = self::$model->get_by_id(99999);
        $this->assertFalse($site);
    }

    // ------------------------------------------------------------------
    // get_params()
    // ------------------------------------------------------------------

    public function testGetParamsReturnsRowsForSite1(): void
    {
        $params = self::$model->get_params(1);
        $this->assertIsArray($params);
        $this->assertNotEmpty($params);
        $this->assertObjectHasProperty('name', $params[0]);
        $this->assertObjectHasProperty('xvalue', $params[0]);
    }

    public function testGetParamsIncludesNoticesParam(): void
    {
        $params = self::$model->get_params(1);
        $names  = array_column($params, 'name');
        $this->assertContains('notices', $names);
    }

    public function testGetParamsReturnsEmptyForNonExistentSite(): void
    {
        $params = self::$model->get_params(99999);
        $this->assertSame([], $params);
    }

    // ------------------------------------------------------------------
    // Base model: get_all() / find() on sites table
    // ------------------------------------------------------------------

    public function testGetAllReturnsSitesArray(): void
    {
        $sites = self::$model->get_all();
        $this->assertIsArray($sites);
        $this->assertNotEmpty($sites);
    }

    public function testFindSiteByDomain(): void
    {
        $site = self::$model->find('sites', '*', ['domain' => 'ZZZDOMAIN']);
        $this->assertIsObject($site);
        $this->assertSame('ZZZDOMAIN', $site->domain);
    }
}
