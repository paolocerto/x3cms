<?php
/**
 * Unit tests for X3users_plugin::loginErrorMessage().
 *
 * loginErrorMessage() was extracted from the private logging() method precisely
 * so that the core message-selection logic can be verified without bootstrapping
 * the full plugin (which depends on X4Core_core::$container, X4Site_model, etc.).
 *
 * Construction is bypassed via ReflectionClass::newInstanceWithoutConstructor() —
 * the method under test receives all its dependencies as explicit arguments.
 *
 * Covers:
 *   - Unknown user (check_username returns 0) → _X3USERS_UNKNOWN_USER
 *   - Known user / wrong password (check_username returns > 0) → _X3USERS_WRONG_PASSWORD
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'system/core/X4Container_core.php';
require_once PATH . 'system/core/X4Plugin_core.php';
require_once PATH . 'system/models/X4Dict_model.php';
require_once PATH . 'system/models/X4Site_model.php';
require_once PATH . 'plugins/x3users/helper/X3users_helper.php';
require_once PATH . 'plugins/x3users/models/X3users_model.php';
require_once PATH . 'plugins/x3users/x3users_plugin.php';

use PHPUnit\Framework\TestCase;
use X3CMS\X4Core_core;
use X3CMS\X4Dict_model;
use X3CMS\X4Model_core;
use X3CMS\X3users_plugin;
use X3CMS\X3users_model;

// ---------------------------------------------------------------------------
// Dictionary constants that loginErrorMessage() returns.
// In production these are set by X4Dict_model::get_wordarray(); here we
// define them directly so the test stays self-contained.
// ---------------------------------------------------------------------------
if (!defined('_X3USERS_UNKNOWN_USER'))   { define('_X3USERS_UNKNOWN_USER',   'unknown_user'); }
if (!defined('_X3USERS_WRONG_PASSWORD')) { define('_X3USERS_WRONG_PASSWORD',  'wrong_password'); }

class X3usersLoggingTest extends TestCase
{
    private X4StubDb $stub;
    private ReflectionMethod $method;
    private object $plugin;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        X4Model_core::setTestDb($this->stub);

        // Bypass the constructor so we don't need X4Core_core::$container,
        // X4Site_model DB queries, or the dict infrastructure.
        $this->plugin = (new ReflectionClass(X3users_plugin::class))
            ->newInstanceWithoutConstructor();

        // Make the protected method callable
        $this->method = new ReflectionMethod(X3users_plugin::class, 'loginErrorMessage');
        $this->method->setAccessible(true);
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
        $this->stub->reset();
    }

    // -------------------------------------------------------------------------
    // Helper: invoke loginErrorMessage with a stub var response
    // -------------------------------------------------------------------------

    private function callWithCount(int $checkUsernameCount): string
    {
        // check_username() calls query_var() — queue the stub response
        $this->stub->addVarResponse($checkUsernameCount);

        $mod = new X3users_model();
        return $this->method->invoke($this->plugin, $mod, 'user@example.com');
    }

    // -------------------------------------------------------------------------
    // Unknown user: email not found at all
    // -------------------------------------------------------------------------

    public function testUnknownUserReturnsUnknownUserMessage(): void
    {
        $msg = $this->callWithCount(0); // 0 rows → user does not exist
        $this->assertSame(_X3USERS_UNKNOWN_USER, $msg);
    }

    // -------------------------------------------------------------------------
    // Known email + wrong password
    // -------------------------------------------------------------------------

    public function testKnownEmailWrongPasswordReturnsWrongPasswordMessage(): void
    {
        $msg = $this->callWithCount(1); // 1 row → user exists, password was wrong
        $this->assertSame(_X3USERS_WRONG_PASSWORD, $msg);
    }

    public function testMultipleRowsAlsoProdicesWrongPasswordMessage(): void
    {
        // Should never happen with a unique email, but the comparison is == 0,
        // so any count > 0 must yield the wrong-password branch.
        $msg = $this->callWithCount(3);
        $this->assertSame(_X3USERS_WRONG_PASSWORD, $msg);
    }
}
