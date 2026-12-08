<?php
/**
 * Unit tests for Bookmark_model.
 *
 * Covers:
 *   exists()
 *     - Returns 0 when bookmark does not exist for the user
 *     - Returns > 0 when the bookmark exists
 *     - int-casts the DB result
 *     - Query contains id_user
 *     - Query contains the bookmark URL
 *     - Fires exactly one query
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'cms/models/Bookmark_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Bookmark_model;
use X3CMS\X4Model_core;

class BookmarkModelTest extends TestCase
{
    private X4StubDb $stub;
    private Bookmark_model $model;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        X4Model_core::setTestDb($this->stub);
        $this->model = new Bookmark_model();
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
        $this->stub->reset();
    }

    public function testExistsReturnsZeroWhenNotFound(): void
    {
        $this->stub->addVarResponse(0);
        $result = $this->model->exists(1, '/admin/pages');
        $this->assertSame(0, $result);
    }

    public function testExistsReturnsPositiveWhenFound(): void
    {
        $this->stub->addVarResponse(1);
        $result = $this->model->exists(1, '/admin/pages');
        $this->assertGreaterThan(0, $result);
    }

    public function testExistsIntCastsDbResult(): void
    {
        $this->stub->addVarResponse('2');
        $result = $this->model->exists(1, '/admin/pages');
        $this->assertIsInt($result);
        $this->assertSame(2, $result);
    }

    public function testExistsQueryContainsIdUser(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists(42, '/admin/articles');
        $this->assertStringContainsString('42', $this->stub->lastQuery());
    }

    public function testExistsQueryContainsBookmarkUrl(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists(1, '/admin/dictionary');
        $this->assertStringContainsString('/admin/dictionary', $this->stub->lastQuery());
    }

    public function testExistsFiresExactlyOneQuery(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists(1, '/admin/pages');
        $this->assertCount(1, $this->stub->queries());
    }
}
