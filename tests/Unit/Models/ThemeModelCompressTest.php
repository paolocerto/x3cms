<?php
/**
 * Unit tests for Theme_model CSS/JS minification.
 *
 * compress_css() and compress_js() are pure string transformations — no DB, no
 * session, no filesystem required.  We instantiate the model normally (stub DB
 * still injected so the parent constructor does not choke) and call the methods
 * directly.
 *
 * Covers compress_css():
 *   - Block comments are stripped
 *   - Space after colon removed                (": " → ":")
 *   - Space after comma removed                (", " → ",")
 *   - Space before opening brace removed       (" {" → "{")
 *   - Space after opening brace removed        ("{ " → "{")
 *   - Space before closing brace removed       (" }" → "}")
 *   - Trailing semicolon-brace removed         (";}" → "}")
 *   - Newlines, tabs and double spaces removed
 *   - Combined realistic snippet minified correctly
 *
 * Covers compress_js():
 *   - Block comments stripped
 *   - Line comments stripped
 *   - Tabs, newlines, double spaces removed
 *   - Spaces before/after closing paren collapsed
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'cms/models/Theme_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Theme_model;
use X3CMS\X4Model_core;

class ThemeModelCompressTest extends TestCase
{
    private Theme_model $model;

    protected function setUp(): void
    {
        $stub = new X4StubDb();
        X4Model_core::setTestDb($stub);
        $this->model = new Theme_model();
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
    }

    // -------------------------------------------------------------------------
    // compress_css()
    // -------------------------------------------------------------------------

    public function testCssBlockCommentIsStripped(): void
    {
        $input  = 'body { /* this is a comment */ color: red; }';
        $result = $this->model->compress_css($input);
        $this->assertStringNotContainsString('/*', $result);
        $this->assertStringNotContainsString('*/', $result);
        $this->assertStringNotContainsString('this is a comment', $result);
    }

    public function testCssMultilineBlockCommentIsStripped(): void
    {
        $input  = "/* \n * multi\n * line\n */ body{color:red;}";
        $result = $this->model->compress_css($input);
        $this->assertStringNotContainsString('/*', $result);
        $this->assertStringContainsString('body', $result);
    }

    public function testCssSpaceAfterColonIsRemoved(): void
    {
        $result = $this->model->compress_css('color: red;');
        $this->assertStringContainsString('color:red;', $result);
    }

    public function testCssSpaceAfterCommaIsRemoved(): void
    {
        $result = $this->model->compress_css('font-family: Arial, sans-serif;');
        $this->assertStringContainsString('Arial,sans-serif', $result);
    }

    public function testCssSpaceBeforeOpenBraceIsRemoved(): void
    {
        $result = $this->model->compress_css('body {color:red;}');
        $this->assertStringContainsString('body{', $result);
    }

    public function testCssSpaceAfterOpenBraceIsRemoved(): void
    {
        $result = $this->model->compress_css('body{ color:red;}');
        $this->assertStringContainsString('body{color', $result);
    }

    public function testCssSpaceBeforeCloseBraceIsRemoved(): void
    {
        // The space before } is removed; the trailing semicolon is also collapsed
        // in the same pass, so the final output is "red}" not "red;}"
        $result = $this->model->compress_css('body{color:red; }');
        $this->assertStringNotContainsString(' }', $result);
        $this->assertStringContainsString('red}', $result);
    }

    public function testCssSemicolonBeforeCloseBraceIsRemoved(): void
    {
        $result = $this->model->compress_css('body{color:red;}');
        // ";}" should collapse to "}"
        $this->assertStringNotContainsString(';}', $result);
        $this->assertStringContainsString('red}', $result);
    }

    public function testCssNewlinesAreRemoved(): void
    {
        $result = $this->model->compress_css("body{\ncolor:red;\n}");
        $this->assertStringNotContainsString("\n", $result);
    }

    public function testCssTabsAreRemoved(): void
    {
        $result = $this->model->compress_css("body{\tcolor:red;}");
        $this->assertStringNotContainsString("\t", $result);
    }

    public function testCssRealisticSnippetMinified(): void
    {
        $input = <<<CSS
        /* Main styles */
        body {
            color: red;
            font-family: Arial, sans-serif;
        }
        CSS;

        $result = $this->model->compress_css($input);

        $this->assertStringNotContainsString('/*', $result);
        $this->assertStringNotContainsString("\n", $result);
        $this->assertStringContainsString('color:red', $result);
        $this->assertStringContainsString('Arial,sans-serif', $result);
    }

    // -------------------------------------------------------------------------
    // compress_js()
    // -------------------------------------------------------------------------

    public function testJsBlockCommentIsStripped(): void
    {
        $result = $this->model->compress_js('/* block comment */ var x = 1;');
        $this->assertStringNotContainsString('/*', $result);
        $this->assertStringNotContainsString('block comment', $result);
        $this->assertStringContainsString('var x = 1;', $result);
    }

    public function testJsLineCommentIsStripped(): void
    {
        $result = $this->model->compress_js("var x = 1; // line comment\nvar y = 2;");
        $this->assertStringNotContainsString('// line comment', $result);
        $this->assertStringContainsString('var x = 1;', $result);
    }

    public function testJsTabsAreRemoved(): void
    {
        $result = $this->model->compress_js("function foo() {\treturn 1; }");
        $this->assertStringNotContainsString("\t", $result);
    }

    public function testJsNewlinesAreRemoved(): void
    {
        $result = $this->model->compress_js("var a = 1;\nvar b = 2;");
        $this->assertStringNotContainsString("\n", $result);
    }

    public function testJsSpaceBeforeClosingParenIsCollapsed(): void
    {
        $result = $this->model->compress_js('foo( x )');
        // spaces before ) should collapse
        $this->assertStringContainsString('x)', $result);
    }

    public function testJsSpaceAfterClosingParenIsCollapsed(): void
    {
        $result = $this->model->compress_js('foo() {');
        // spaces after ) should collapse
        $this->assertStringContainsString('){', $result);
    }
}
