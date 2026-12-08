<?php
/**
 * Unit tests for X3form_builder_plugin::checkbox_checking().
 *
 * checkbox_checking() mutates a $_post array in-place: for every field of
 * type 'checkbox', it replaces the submitted value with the _YES constant
 * if the key is present, or _NO if it is absent (i.e. unchecked boxes are
 * not submitted by browsers at all).
 *
 * The method is private and takes no database or HTTP dependencies, so we
 * test it with ReflectionMethod without bootstrapping the full plugin.
 *
 * Covers:
 *   - Checked checkbox → value becomes _YES
 *   - Unchecked checkbox (key absent from $_post) → value becomes _NO
 *   - Non-checkbox fields are left untouched
 *   - Multiple checkboxes in one call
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
require_once PATH . 'plugins/x3form_builder/helper/X3form_builder_helper.php';
require_once PATH . 'plugins/x3form_builder/models/X3form_builder_model.php';
require_once PATH . 'plugins/x3form_builder/x3form_builder_plugin.php';

use PHPUnit\Framework\TestCase;
use X3CMS\X3form_builder_plugin;

// Dictionary constants returned by checkbox_checking().
// In production these are loaded from the DB; define them directly here.
if (!defined('_YES')) { define('_YES', 'yes'); }
if (!defined('_NO'))  { define('_NO',  'no');  }

class X3formBuilderCheckboxTest extends TestCase
{
    private ReflectionMethod $method;
    private object $plugin;

    protected function setUp(): void
    {
        // Bypass constructor — checkbox_checking() uses no $this-> state.
        $this->plugin = (new ReflectionClass(X3form_builder_plugin::class))
            ->newInstanceWithoutConstructor();

        $this->method = new ReflectionMethod(X3form_builder_plugin::class, 'checkbox_checking');
        $this->method->setAccessible(true);
    }

    // -------------------------------------------------------------------------
    // Helper: invoke checkbox_checking with a post array and field list.
    // checkbox_checking() takes &$_post by reference, so we use invokeArgs()
    // with a reference — otherwise the mutation is invisible to the caller.
    // -------------------------------------------------------------------------

    private function check(array &$post, array $fields): void
    {
        $this->method->invokeArgs($this->plugin, [&$post, $fields]);
    }

    // -------------------------------------------------------------------------
    // Checked checkbox — key is present in $_post
    // -------------------------------------------------------------------------

    public function testCheckedCheckboxBecomesYes(): void
    {
        $post   = ['agree' => '1'];   // browser sends some truthy value
        $fields = [['type' => 'checkbox', 'name' => 'agree']];

        $this->check($post, $fields);

        $this->assertSame(_YES, $post['agree']);
    }

    // -------------------------------------------------------------------------
    // Unchecked checkbox — key is absent from $_post (browser omits it)
    // -------------------------------------------------------------------------

    public function testUncheckedCheckboxBecomesNo(): void
    {
        $post   = [];                 // unchecked → not submitted
        $fields = [['type' => 'checkbox', 'name' => 'newsletter']];

        $this->check($post, $fields);

        $this->assertSame(_NO, $post['newsletter']);
    }

    // -------------------------------------------------------------------------
    // Non-checkbox fields are untouched
    // -------------------------------------------------------------------------

    public function testNonCheckboxFieldsAreUntouched(): void
    {
        $post   = ['name' => 'Alice', 'age' => '30'];
        $fields = [
            ['type' => 'text',   'name' => 'name'],
            ['type' => 'number', 'name' => 'age'],
        ];

        $this->check($post, $fields);

        $this->assertSame('Alice', $post['name']);
        $this->assertSame('30',    $post['age']);
    }

    // -------------------------------------------------------------------------
    // Multiple checkboxes in a single call
    // -------------------------------------------------------------------------

    public function testMultipleCheckboxesMixedState(): void
    {
        $post   = ['terms' => '1'];   // 'terms' checked, 'promo' unchecked
        $fields = [
            ['type' => 'checkbox', 'name' => 'terms'],
            ['type' => 'checkbox', 'name' => 'promo'],
        ];

        $this->check($post, $fields);

        $this->assertSame(_YES, $post['terms'],  'Checked box must become _YES');
        $this->assertSame(_NO,  $post['promo'],  'Unchecked box must become _NO');
    }

    // -------------------------------------------------------------------------
    // Mixed field types — only checkboxes are rewritten
    // -------------------------------------------------------------------------

    public function testMixedFieldTypesOnlyCheckboxesRewritten(): void
    {
        $post   = ['email' => 'a@b.com', 'subscribe' => '1'];
        $fields = [
            ['type' => 'email',    'name' => 'email'],
            ['type' => 'checkbox', 'name' => 'subscribe'],
        ];

        $this->check($post, $fields);

        $this->assertSame('a@b.com', $post['email'],     'Text field must not be modified');
        $this->assertSame(_YES,      $post['subscribe'], 'Checkbox must be rewritten');
    }
}
