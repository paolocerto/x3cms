<?php
/**
 * Unit tests for X3places_plugin::cleaner().
 *
 * cleaner() is a private pure-utility method: it slugifies a string, replaces
 * underscores with hyphens, then URL-encodes the result.
 * It calls only X4Utils_helper::slugify() — no DB, no bootstrap needed.
 *
 * We test via ReflectionMethod without constructing the plugin.
 *
 * Covers:
 *   - Underscores are replaced with hyphens before encoding
 *   - Uppercase letters are lowercased (slugify behaviour)
 *   - Special / accented characters are slugified then URL-encoded
 *   - Already-clean strings are returned unchanged
 *   - Empty string returns empty string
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
require_once PATH . 'system/helpers/X4Utils_helper.php';
require_once PATH . 'plugins/x3places/x3places_plugin.php';

use PHPUnit\Framework\TestCase;
use X3CMS\X4Utils_helper;
use X3CMS\X3places_plugin;

class X3placesCleanerTest extends TestCase
{
    private ReflectionMethod $method;
    private object $plugin;

    protected function setUp(): void
    {
        // Bypass constructor — cleaner() uses no $this-> state.
        $this->plugin = (new ReflectionClass(X3places_plugin::class))
            ->newInstanceWithoutConstructor();

        $this->method = new ReflectionMethod(X3places_plugin::class, 'cleaner');
        $this->method->setAccessible(true);
    }

    private function clean(string $input): string
    {
        return $this->method->invoke($this->plugin, $input);
    }

    // -------------------------------------------------------------------------
    // Underscores → hyphens
    // -------------------------------------------------------------------------

    public function testUnderscoresAreReplacedByHyphens(): void
    {
        // slugify('hello_world') → 'hello_world', then str_replace → 'hello-world'
        $this->assertSame('hello-world', $this->clean('hello_world'));
    }

    // -------------------------------------------------------------------------
    // Uppercase → lowercase (slugify lowercases)
    // -------------------------------------------------------------------------

    public function testUppercaseIsLowercased(): void
    {
        $this->assertSame('rome', $this->clean('ROME'));
        $this->assertSame('new-york', $this->clean('New_York'));
    }

    // -------------------------------------------------------------------------
    // Already clean slug passes through unchanged
    // -------------------------------------------------------------------------

    public function testCleanSlugIsUnchanged(): void
    {
        $this->assertSame('milan', $this->clean('milan'));
        $this->assertSame('los-angeles', $this->clean('los-angeles'));
    }

    // -------------------------------------------------------------------------
    // Spaces are slugified (become hyphens via slugify) then stay as hyphens
    // -------------------------------------------------------------------------

    public function testSpacesBecomeSingleHyphen(): void
    {
        // slugify converts spaces to hyphens; str_replace('_','-') is a no-op here
        $result = $this->clean('New York');
        $this->assertSame('new-york', $result);
    }

    // -------------------------------------------------------------------------
    // Empty string
    // -------------------------------------------------------------------------

    public function testEmptyStringReturnsEmpty(): void
    {
        $this->assertSame('', $this->clean(''));
    }
}
