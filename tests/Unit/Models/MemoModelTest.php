<?php
/**
 * Unit tests for Memo_model.
 *
 * Covers:
 *   count_memos()
 *     - Returns ['n' => 'note'] when the COUNT is > 0
 *     - Returns ['n' => '']     when the COUNT is 0
 *     - Query contains the URL
 *     - Query contains the id_user
 *     - Fires exactly one query
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'cms/models/Memo_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Memo_model;
use X3CMS\X4Model_core;

class MemoModelTest extends TestCase
{
    private X4StubDb $stub;
    private Memo_model $model;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        X4Model_core::setTestDb($this->stub);
        $this->model = new Memo_model();
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
        $this->stub->reset();
    }

    public function testCountMemosReturnsNoteKeyWhenCountIsPositive(): void
    {
        $this->stub->addVarResponse(3);
        $result = $this->model->count_memos('/admin/pages', 1);
        $this->assertSame(['n' => 'note'], $result);
    }

    public function testCountMemosReturnsEmptyNKeyWhenCountIsZero(): void
    {
        $this->stub->addVarResponse(0);
        $result = $this->model->count_memos('/admin/pages', 1);
        $this->assertSame(['n' => ''], $result);
    }

    public function testCountMemosWithOneCountReturnsNote(): void
    {
        $this->stub->addVarResponse(1);
        $result = $this->model->count_memos('/admin/articles', 5);
        $this->assertSame('note', $result['n']);
    }

    public function testCountMemosQueryContainsUrl(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->count_memos('/admin/dictionary', 1);
        $this->assertStringContainsString('/admin/dictionary', $this->stub->lastQuery());
    }

    public function testCountMemosQueryContainsIdUser(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->count_memos('/admin/pages', 99);
        $this->assertStringContainsString('99', $this->stub->lastQuery());
    }

    public function testCountMemosFiresExactlyOneQuery(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->count_memos('/test', 1);
        $this->assertCount(1, $this->stub->queries());
    }
}
