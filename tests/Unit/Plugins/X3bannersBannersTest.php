<?php
/**
 * Unit tests for X3banners_plugin::hex2rgba().
 *
 * hex2rgba() is a private pure-utility method that converts a CSS hex colour
 * string into an rgba() string with full opacity.  It has no dependencies on
 * the database or the plugin bootstrap, so we test it via Reflection without
 * constructing the plugin.
 *
 * Covers:
 *   - Six-digit hex (#rrggbb) → rgba(r,g,b,1)
 *   - Three-digit hex (#rgb)  → rgba(r,g,b,1)  (each nibble doubled)
 *   - Leading '#' is stripped
 *   - Black (#000000) and white (#ffffff) edge cases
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
require_once PATH . 'plugins/x3banners/models/X3banners_model.php';
require_once PATH . 'plugins/x3banners/x3banners_plugin.php';

use PHPUnit\Framework\TestCase;
use X3CMS\X3banners_plugin;

class X3bannersBannersTest extends TestCase
{
    private ReflectionMethod $method;
    private object $plugin;

    protected function setUp(): void
    {
        // Bypass constructor — no DB, no container, no dict needed.
        $this->plugin = (new ReflectionClass(X3banners_plugin::class))
            ->newInstanceWithoutConstructor();

        $this->method = new ReflectionMethod(X3banners_plugin::class, 'hex2rgba');
        $this->method->setAccessible(true);
    }

    // -------------------------------------------------------------------------
    // Six-digit hex
    // -------------------------------------------------------------------------

    /**
     * @dataProvider sixDigitProvider
     */
    public function testSixDigitHex(string $hex, string $expected): void
    {
        $this->assertSame($expected, $this->method->invoke($this->plugin, $hex));
    }

    public static function sixDigitProvider(): array
    {
        return [
            'black'   => ['#000000', 'rgba(0,0,0,1)'],
            'white'   => ['#ffffff', 'rgba(255,255,255,1)'],
            'red'     => ['#ff0000', 'rgba(255,0,0,1)'],
            'green'   => ['#00ff00', 'rgba(0,255,0,1)'],
            'blue'    => ['#0000ff', 'rgba(0,0,255,1)'],
            'mixed'   => ['#1a2b3c', 'rgba(26,43,60,1)'],
        ];
    }

    // -------------------------------------------------------------------------
    // Three-digit hex — each nibble is doubled: #rgb → #rrggbb
    // -------------------------------------------------------------------------

    /**
     * @dataProvider threeDigitProvider
     */
    public function testThreeDigitHex(string $hex, string $expected): void
    {
        $this->assertSame($expected, $this->method->invoke($this->plugin, $hex));
    }

    public static function threeDigitProvider(): array
    {
        // #abc → #aabbcc → rgba(170,187,204,1)
        return [
            'short black' => ['#000', 'rgba(0,0,0,1)'],
            'short white' => ['#fff', 'rgba(255,255,255,1)'],
            'short mixed' => ['#abc', 'rgba(170,187,204,1)'],
        ];
    }

    // -------------------------------------------------------------------------
    // Output always ends with ,1) — full opacity
    // -------------------------------------------------------------------------

    public function testOutputAlwaysHasFullOpacity(): void
    {
        $result = $this->method->invoke($this->plugin, '#336699');
        $this->assertStringEndsWith(',1)', $result);
        $this->assertStringStartsWith('rgba(', $result);
    }
}
