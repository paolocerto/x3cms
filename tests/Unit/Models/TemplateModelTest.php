<?php
/**
 * Unit tests for Template_model.
 *
 * Covers:
 *   get_css()
 *     - Returns a string (casts query_var result)
 *     - Passes template name to SQL
 *     - Passes id_area to SQL
 *
 *   uninstall()
 *     - template name = 'base' → returns error array; no DELETE fired
 *     - template name != 'base', exec fails → returns error array
 *     - template name != 'base', exec succeeds → DELETE is fired
 *
 *   get_tpl_installed()
 *     - Passes id_theme to SQL
 *     - Returns rows from DB
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'cms/models/Template_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Template_model;
use X3CMS\X4Model_core;

class TemplateModelTest extends TestCase
{
    private X4StubDb $stub;
    private Template_model $model;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        X4Model_core::setTestDb($this->stub);
        $this->model = new Template_model();
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
        $this->stub->reset();
    }

    // -------------------------------------------------------------------------
    // get_css()
    // -------------------------------------------------------------------------

    public function testGetCssReturnsString(): void
    {
        $this->stub->addVarResponse('base');
        $result = $this->model->get_css(1, 'homepage');
        $this->assertIsString($result);
        $this->assertSame('base', $result);
    }

    public function testGetCssReturnsEmptyStringWhenNotFound(): void
    {
        $this->stub->addVarResponse(false);
        $result = $this->model->get_css(1, 'missing');
        $this->assertSame('', $result);
    }

    public function testGetCssQueryContainsTemplateName(): void
    {
        $this->stub->addVarResponse('');
        $this->model->get_css(1, 'special-tpl');
        $this->assertStringContainsString('special-tpl', $this->stub->lastQuery());
    }

    public function testGetCssQueryContainsIdArea(): void
    {
        $this->stub->addVarResponse('');
        $this->model->get_css(7, 'base');
        $this->assertStringContainsString('7', $this->stub->lastQuery());
    }

    // -------------------------------------------------------------------------
    // uninstall()
    // -------------------------------------------------------------------------

    public function testUninstallWithBaseTemplateReturnsErrorArray(): void
    {
        // get_by_id() fires query_row → returns object with name='base'
        $this->stub->addRowResponse((object)['id' => 1, 'name' => 'base']);
        $result = $this->model->uninstall(1, 'base');
        $this->assertIsArray($result);
        $this->assertNotEmpty($result);
        // Error code must mention that default template cannot be uninstalled
        $this->assertSame('_DEFAULT_TEMPLATE_CANT_BE_UNINSTALLED', $result[0]['error']);
    }

    public function testUninstallWithBaseTemplateDoesNotFireDelete(): void
    {
        $this->stub->addRowResponse((object)['id' => 1, 'name' => 'base']);
        $this->model->uninstall(1, 'base');
        // Only query_row for get_by_id should have fired — no DELETE
        $sql = implode(' ', $this->stub->queries());
        $this->assertStringNotContainsString('DELETE', $sql);
    }

    public function testUninstallWithNonBaseTemplateFiresDelete(): void
    {
        $this->stub->addRowResponse((object)['id' => 2, 'name' => 'blog']);
        $this->stub->addExecResponse(0, 1);
        $this->model->uninstall(2, 'blog');
        $sql = implode(' ', $this->stub->queries());
        $this->assertStringContainsString('DELETE', $sql);
    }

    public function testUninstallWithNonBaseTemplateFailsReturnsErrorArray(): void
    {
        $this->stub->addRowResponse((object)['id' => 2, 'name' => 'blog']);
        $this->stub->addExecResponse(0, 0);   // affected rows = 0 → failure
        $result = $this->model->uninstall(2, 'blog');
        $this->assertIsArray($result);
        $this->assertSame('_TEMPLATE_NOT_UNINSTALLED', $result[0]['error']);
    }

    // -------------------------------------------------------------------------
    // get_tpl_installed()
    // -------------------------------------------------------------------------

    public function testGetTplInstalledPassesIdThemeToSql(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_tpl_installed(3);
        $this->assertStringContainsString('3', $this->stub->lastQuery());
    }

    public function testGetTplInstalledReturnsRowsFromDb(): void
    {
        $rows = [(object)['id' => 1, 'name' => 'base']];
        $this->stub->addRowsResponse($rows);
        $result = $this->model->get_tpl_installed(1);
        $this->assertSame($rows, $result);
    }
}
