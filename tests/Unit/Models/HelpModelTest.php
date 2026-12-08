<?php
/**
 * Unit tests for Help_model.
 *
 * Covers:
 *   get_subpages()
 *     - Passes id_area (from the page object) to SQL
 *     - Passes lang to SQL
 *     - Passes parent URL (xfrom) to SQL
 *     - Returns rows from DB
 *     - Fires exactly one query
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'cms/models/Help_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Help_model;
use X3CMS\X4Model_core;

class HelpModelTest extends TestCase
{
    private X4StubDb $stub;
    private Help_model $model;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        X4Model_core::setTestDb($this->stub);
        $this->model = new Help_model();
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
        $this->stub->reset();
    }

    private function samplePage(): stdClass
    {
        return (object)['id_area' => 2, 'lang' => 'en', 'url' => 'help'];
    }

    public function testGetSubpagesFiresExactlyOneQuery(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_subpages($this->samplePage());
        $this->assertCount(1, $this->stub->queries());
    }

    public function testGetSubpagesPassesIdAreaToSql(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_subpages($this->samplePage());
        $this->assertStringContainsString('2', $this->stub->lastQuery());
    }

    public function testGetSubpagesPassesLangToSql(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_subpages($this->samplePage());
        $this->assertStringContainsString('en', $this->stub->lastQuery());
    }

    public function testGetSubpagesPassesParentUrlToSql(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_subpages($this->samplePage());
        $this->assertStringContainsString('help', $this->stub->lastQuery());
    }

    public function testGetSubpagesReturnsRowsFromDb(): void
    {
        $rows = [(object)['id' => 10, 'url' => 'help/intro']];
        $this->stub->addRowsResponse($rows);
        $result = $this->model->get_subpages($this->samplePage());
        $this->assertSame($rows, $result);
    }

    public function testGetSubpagesReturnsEmptyArrayWhenNone(): void
    {
        $this->stub->addRowsResponse([]);
        $this->assertSame([], $this->model->get_subpages($this->samplePage()));
    }
}
