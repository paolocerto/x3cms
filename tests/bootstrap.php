<?php
use X3CMS\X4Validation_helper;

/**
 * PHPUnit bootstrap for X3 CMS
 *
 * Defines the constants that every CMS file guards with
 *   defined('ROOT') or die('No direct script access.')
 * then requires the classes needed by the test suites.
 *
 * No database, no HTTP server, no session needed for Unit tests.
 */

// ---------------------------------------------------------------------------
// Path constants  (mirror what page.php defines at runtime)
// ---------------------------------------------------------------------------
$projectRoot = dirname(__DIR__) . '/';

define('ROOT',  '/');
define('PATH',  $projectRoot);
define('SPATH', $projectRoot . 'system/');
define('APATH', $projectRoot . 'cms/');
define('TPATH', $projectRoot . 'themes/');
define('FFPATH', $projectRoot . 'public/files/');

// ---------------------------------------------------------------------------
// App-level constants used by helpers and core classes
// ---------------------------------------------------------------------------
define('NL',       "\n");
define('BR',       '<br />');
define('RN',       "\r\n");
define('_TRAIT_',  ' - ');

define('DEBUG',          false);
define('LOGS',           false);
define('CACHE',          false);
define('APC',            false);
define('MULTILANGUAGE',  false);

define('HASH',       'sha256');
define('SALT',       'test_salt');
define('SPREFIX',    'x3_');
define('COOKIE',     'x3test');
define('SITE',       'testsite');
define('TIMEZONE',   'Europe/Rome');
define('DATE_FORMAT',     'd/m/Y');
define('DATETIME_FORMAT', 'd/m/Y H:i');
define('DATE_SEP',   '-');

// ---------------------------------------------------------------------------
// Require helpers under test
// ---------------------------------------------------------------------------
require_once SPATH . 'helpers/X4Time_helper.php';       // needed by X4Checker_helper
require_once SPATH . 'helpers/X4Text_helper.php';
require_once SPATH . 'helpers/X4Array_helper.php';
require_once SPATH . 'helpers/X4Checker_helper.php';
require_once SPATH . 'helpers/X4Validation_helper.php';
require_once SPATH . 'helpers/X4Pagination_helper.php';
require_once SPATH . 'helpers/X4Utils_helper.php';
require_once SPATH . 'helpers/X4Url_helper.php';
require_once SPATH . 'helpers/X4Form_helper.php';     // needed by X4Validation_helper::form()
require_once SPATH . 'core/X4Route_core.php';
// DI container — must be loaded before X4Core_core anywhere it is used
require_once SPATH . 'core/X4Container_core.php';
require_once SPATH . 'core/X4Model_core.php';   // X4Model_core + X3db_driver
require_once SPATH . 'core/X4Plugin_core.php';  // X4Plugin_core
require_once SPATH . 'controllers/X3ui_controller.php';

