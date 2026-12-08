<?php
/**
 * Unit tests for Log_model.
 *
 * Covers:
 *   unlog()
 *     - Fires a DELETE query
 *     - Query contains the 'who' value
 *     - Query contains the 'action' (case) value
 *     - Query contains the 'what' value
 *     - Query contains the 'id_what' value
 *     - Returns the exec result array
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'cms/models/Log_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Log_model;
use X3CMS\X4Model_core;

class LogModelTest extends TestCase
{
    private X4StubDb $stub;
    private Log_model $model;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        X4Model_core::setTestDb($this->stub);
        $this->model = new Log_model();
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
        $this->stub->reset();
    }

    private function sampleData(): array
    {
        return ['who' => 5, 'what' => 'articles', 'id_what' => 42];
    }

    public function testUnlogFiresDeleteQuery(): void
    {
        $this->stub->addExecResponse(0, 1);
        $this->model->unlog('delete', $this->sampleData());
        $this->assertStringContainsString('DELETE', $this->stub->lastQuery());
    }

    public function testUnlogQueryContainsWho(): void
    {
        $this->stub->addExecResponse(0, 1);
        $this->model->unlog('delete', $this->sampleData());
        $this->assertStringContainsString('5', $this->stub->lastQuery());
    }

    public function testUnlogQueryContainsAction(): void
    {
        $this->stub->addExecResponse(0, 1);
        $this->model->unlog('publish', $this->sampleData());
        $this->assertStringContainsString('publish', $this->stub->lastQuery());
    }

    public function testUnlogQueryContainsWhat(): void
    {
        $this->stub->addExecResponse(0, 1);
        $this->model->unlog('delete', $this->sampleData());
        $this->assertStringContainsString('articles', $this->stub->lastQuery());
    }

    public function testUnlogQueryContainsIdWhat(): void
    {
        $this->stub->addExecResponse(0, 1);
        $this->model->unlog('delete', $this->sampleData());
        $this->assertStringContainsString('42', $this->stub->lastQuery());
    }

    public function testUnlogReturnsExecResult(): void
    {
        $this->stub->addExecResponse(0, 1);
        $result = $this->model->unlog('delete', $this->sampleData());
        $this->assertIsArray($result);
        $this->assertSame(1, $result[1]);
    }

    public function testUnlogFiresExactlyOneQuery(): void
    {
        $this->stub->addExecResponse(0, 1);
        $this->model->unlog('delete', $this->sampleData());
        $this->assertCount(1, $this->stub->queries());
    }
}
