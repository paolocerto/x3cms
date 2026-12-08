<?php
/**
 * Unit tests for User_model::exists().
 *
 * exists() checks whether a given username OR email is already in use by
 * another user.  When $id > 0 the current user is excluded from the count
 * (edit-self use-case), when $id = 0 no exclusion is applied (new-user
 * use-case).
 *
 * Covers:
 *   - Returns 0 when neither username nor email exists
 *   - Returns > 0 when a match is found
 *   - $id = 0 → no "AND id <> N" clause in SQL
 *   - $id > 0 → "AND id <> N" clause is present in SQL
 *   - Exactly one DB query is fired per call
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'cms/models/User_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\User_model;
use X3CMS\X4Model_core;

class UserModelExistsTest extends TestCase
{
    private X4StubDb $stub;
    private User_model $model;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        X4Model_core::setTestDb($this->stub);
        $this->model = new User_model();
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
        $this->stub->reset();
    }

    public function testExistsReturnsZeroWhenNoMatch(): void
    {
        $this->stub->addVarResponse(0);
        $result = $this->model->exists('alice', 'alice@example.com');
        $this->assertSame(0, $result);
    }

    public function testExistsReturnsPositiveWhenUsernameAlreadyUsed(): void
    {
        $this->stub->addVarResponse(1);
        $result = $this->model->exists('alice', 'new@example.com');
        $this->assertGreaterThan(0, $result);
    }

    public function testExistsReturnsIntCast(): void
    {
        // DB may return a string "2" — ensure int is returned
        $this->stub->addVarResponse('2');
        $result = $this->model->exists('bob', 'bob@example.com');
        $this->assertIsInt($result);
        $this->assertSame(2, $result);
    }

    public function testExistsWithZeroIdDoesNotAddExclusionClause(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists('carol', 'carol@example.com', 0);
        $sql = $this->stub->lastQuery();
        $this->assertStringNotContainsString('id <>', $sql);
    }

    public function testExistsWithNonZeroIdAddsExclusionClause(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists('carol', 'carol@example.com', 42);
        $sql = $this->stub->lastQuery();
        $this->assertStringContainsString('id <> 42', $sql);
    }

    public function testExistsFiresExactlyOneQuery(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists('dave', 'dave@example.com');
        $this->assertCount(1, $this->stub->queries());
    }

    public function testExistsQueryContainsUsername(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists('uniqueuser', 'u@example.com');
        $this->assertStringContainsString('uniqueuser', $this->stub->lastQuery());
    }

    public function testExistsQueryContainsEmail(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->exists('someuser', 'unique@test.org');
        $this->assertStringContainsString('unique@test.org', $this->stub->lastQuery());
    }
}
