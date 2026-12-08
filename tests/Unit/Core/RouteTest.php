<?php
/**
 * Tests for X4Route_core::set_route()
 *
 * X4Route_core is entirely static, so setUp() resets all properties
 * between tests using direct assignment (they are all public static).
 *
 * Constants needed by the router:
 *   ROOT    — relative web root  (defined in bootstrap as '/')
 *   APATH   — absolute path to cms/ (defined in bootstrap)
 *   SPATH   — absolute path to system/ (defined in bootstrap)
 *   MULTILANGUAGE — false (defined in bootstrap)
 */

use PHPUnit\Framework\TestCase;
use X3CMS\X4Route_core;

class RouteTest extends TestCase
{
    /**
     * Reset all static state before every test so tests are independent.
     */
    protected function setUp(): void
    {
        X4Route_core::$lang         = '';
        X4Route_core::$area         = 'public';
        X4Route_core::$folder       = 'public';
        X4Route_core::$control      = 'home';
        X4Route_core::$method       = '_default';
        X4Route_core::$args         = [];
        X4Route_core::$query_string = '';
        X4Route_core::$post         = false;
        X4Route_core::$input        = false;
        X4Route_core::$uri          = '';
    }

    /** Default config used across tests. */
    private function defaultConfig(): array
    {
        return ['x3default_route' => 'public/home'];
    }

    // ------------------------------------------------------------------
    // Empty / root URI → falls back to default route
    // ------------------------------------------------------------------

    public function testEmptyUriUsesDefaultRoute(): void
    {
        X4Route_core::set_route('/', $this->defaultConfig());

        $this->assertSame('public', X4Route_core::$area);
        $this->assertSame('home',   X4Route_core::$control);
    }

    // ------------------------------------------------------------------
    // Simple controller-only route  /home
    // ------------------------------------------------------------------

    public function testSimpleControllerRoute(): void
    {
        X4Route_core::set_route('/home', $this->defaultConfig());

        $this->assertSame('public', X4Route_core::$area);
        $this->assertSame('home',   X4Route_core::$control);
        $this->assertSame('_default', X4Route_core::$method);
    }

    // ------------------------------------------------------------------
    // Area + controller  /admin/users
    // ------------------------------------------------------------------

    public function testAreaAndControllerRoute(): void
    {
        X4Route_core::set_route('/admin/users', $this->defaultConfig());

        $this->assertSame('admin', X4Route_core::$area);
        $this->assertSame('admin', X4Route_core::$folder);
        $this->assertSame('users', X4Route_core::$control);
        $this->assertSame('_default', X4Route_core::$method);
    }

    // ------------------------------------------------------------------
    // Area + controller + method  /admin/users/list
    // ------------------------------------------------------------------

    public function testFullThreeSegmentRoute(): void
    {
        X4Route_core::set_route('/admin/users/list', $this->defaultConfig());

        $this->assertSame('admin', X4Route_core::$area);
        $this->assertSame('users', X4Route_core::$control);
        $this->assertSame('list',  X4Route_core::$method);
        $this->assertEmpty(X4Route_core::$args);
    }

    // ------------------------------------------------------------------
    // Area + controller + method + args  /public/article/show/42
    // ------------------------------------------------------------------

    public function testRouteWithArguments(): void
    {
        X4Route_core::set_route('/public/article/show/42', $this->defaultConfig());

        $this->assertSame('public',  X4Route_core::$area);
        $this->assertSame('article', X4Route_core::$control);
        $this->assertSame('show',    X4Route_core::$method);
        $this->assertSame(['42'],    X4Route_core::$args);
    }

    // ------------------------------------------------------------------
    // Language prefix  /en/home  (2-char first segment)
    // ------------------------------------------------------------------

    public function testLanguagePrefixIsDetected(): void
    {
        X4Route_core::set_route('/en/home', $this->defaultConfig());

        $this->assertSame('en',     X4Route_core::$lang);
        $this->assertSame('public', X4Route_core::$area);
        $this->assertSame('home',   X4Route_core::$control);
    }

    public function testLanguagePrefixWithArea(): void
    {
        X4Route_core::set_route('/it/admin/dashboard', $this->defaultConfig());

        $this->assertSame('it',        X4Route_core::$lang);
        $this->assertSame('admin',     X4Route_core::$area);
        $this->assertSame('dashboard', X4Route_core::$control);
    }

    // ------------------------------------------------------------------
    // Query string is separated from URI segments
    // ------------------------------------------------------------------

    public function testQueryStringIsSeparated(): void
    {
        X4Route_core::set_route('/public/search?q=hello&page=2', $this->defaultConfig());

        $this->assertSame('search',      X4Route_core::$control);
        $this->assertSame('q=hello&page=2', X4Route_core::$query_string);
    }

    // ------------------------------------------------------------------
    // call_plugin alias is resolved to 'plugin'
    // ------------------------------------------------------------------

    public function testCallPluginControllerIsAliased(): void
    {
        X4Route_core::set_route('/public/plugin/run', $this->defaultConfig());

        $this->assertSame('plugin', X4Route_core::$control);
        $this->assertSame('run',    X4Route_core::$method);
    }

    // ------------------------------------------------------------------
    // URI is stored verbatim
    // ------------------------------------------------------------------

    public function testUriIsStoredVerbatim(): void
    {
        $uri = '/admin/users/edit/5';
        X4Route_core::set_route($uri, $this->defaultConfig());
        $this->assertSame($uri, X4Route_core::$uri);
    }
}
