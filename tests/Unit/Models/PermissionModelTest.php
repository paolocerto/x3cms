<?php
/**
 * Unit tests for Permission_model business logic.
 *
 * Covers the three check_priv() branches, get_levels() level cap,
 * and the full four-branch pexec() decision tree — all without a database.
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'cms/models/Permission_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Permission_model;
use X3CMS\X4Model_core;

class PermissionModelTest extends TestCase
{
    private X4StubDb $stub;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        X4Model_core::setTestDb($this->stub);
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
        $this->stub->reset();
    }

    // -------------------------------------------------------------------------
    // check_priv() — three SQL branches
    // -------------------------------------------------------------------------

    public function testCheckPrivWithIdWhatAndIdAreaRunsJoinWithAreaClause(): void
    {
        $this->stub->addVarResponse(3);  // level returned by query_var
        $model = new Permission_model();

        $result = $model->check_priv(id_user: 7, what: 'articles', id_what: 42, id_area: 5);

        $this->assertSame(3, $result);
        $sql = $this->stub->lastQuery();
        $this->assertStringContainsString('u.id_area = 5', $sql, 'Area clause must be present');
        $this->assertStringContainsString('id_what = 42', $sql);
        $this->assertStringContainsString('id_user = 7', $sql);
    }

    public function testCheckPrivWithIdWhatAndNoAreaOmitsAreaClause(): void
    {
        $this->stub->addVarResponse(2);
        $model = new Permission_model();

        $model->check_priv(id_user: 7, what: 'articles', id_what: 42, id_area: 0);

        $sql = $this->stub->lastQuery();
        $this->assertStringNotContainsString('u.id_area =', $sql, 'Area clause must be absent when id_area=0');
        $this->assertStringContainsString('id_what = 42', $sql);
    }

    public function testCheckPrivWithZeroIdWhatRunsSimpleUprivsQuery(): void
    {
        $this->stub->addVarResponse(1);
        $model = new Permission_model();

        $result = $model->check_priv(id_user: 7, what: 'articles', id_what: 0, id_area: 5);

        $this->assertSame(1, $result);
        $sql = $this->stub->lastQuery();
        // Simple query — no JOIN and no id_what
        $this->assertStringNotContainsString('JOIN', $sql);
        $this->assertStringContainsString('uprivs', $sql);
    }

    public function testCheckPrivReturnsCastToInt(): void
    {
        $this->stub->addVarResponse('2');  // DB often returns strings
        $model = new Permission_model();

        $result = $model->check_priv(1, 'articles', 10, 1);

        $this->assertSame(2, $result);
        $this->assertIsInt($result);
    }

    public function testCheckPrivReturnsZeroWhenQueryReturnsNull(): void
    {
        $this->stub->addVarResponse(false);  // stub default when queue empty
        $model = new Permission_model();

        $result = $model->check_priv(1, 'articles', 10, 1);

        $this->assertSame(0, $result);
    }

    // -------------------------------------------------------------------------
    // get_levels() — respects $this->level cap
    // -------------------------------------------------------------------------

    public function testGetLevelsUsesUserLevelAsCap(): void
    {
        $this->stub->addRowsResponse([
            (object)['id' => 1, 'name' => 'view'],
            (object)['id' => 2, 'name' => 'edit'],
            (object)['id' => 3, 'name' => 'manage'],
        ]);

        $model = (new Permission_model())->set_level(3);
        $model->get_levels();

        $sql = $this->stub->lastQuery();
        $this->assertStringContainsString('id <= 3', $sql, 'Query must cap at user level 3');
    }

    public function testGetLevelsDefaultsToFourWhenLevelIsZero(): void
    {
        $this->stub->addRowsResponse([]);
        $model = new Permission_model();
        // level not set → $this->level = 0

        $model->get_levels();

        $sql = $this->stub->lastQuery();
        $this->assertStringContainsString('id <= 4', $sql, 'Default cap must be 4');
    }

    // -------------------------------------------------------------------------
    // pexec() — four-branch decision tree
    // -------------------------------------------------------------------------

    /**
     * Branch: priv record EXISTS, upriv.level differs from item level,
     *         priv.level also differs → UPDATE the existing priv row.
     */
    public function testPexecUpdatesWhenPrivExistsAndLevelsDiffer(): void
    {
        $upriv = (object)['id' => 10, 'level' => 2];
        $priv  = (object)['id' => 55, 'level' => 2];

        // pexec calls get_upriv() then get_priv() — both are query_row()
        $this->stub->addRowResponse($upriv);
        $this->stub->addRowResponse($priv);
        // multi_exec() drives single_exec() for each SQL statement
        $this->stub->addExecResponse(0, 1);

        $model = new Permission_model();
        $model->pexec('articles', [['id_user' => 7, 'id_what' => 42, 'level' => 3]], 5);

        // Only one UPDATE should have been generated
        $sqls = $this->stub->queries();
        $updateSqls = array_filter($sqls, fn($s) => str_starts_with(trim($s), 'UPDATE'));
        $this->assertCount(1, $updateSqls, 'Exactly one UPDATE must be issued');
        $this->assertStringContainsString('level = 3', array_values($updateSqls)[0]);
        $this->assertStringContainsString('id = 55', array_values($updateSqls)[0]);
    }

    /**
     * Branch: priv EXISTS, upriv.level MATCHES item level → DELETE the exception row.
     */
    public function testPexecDeletesWhenPrivExistsAndLevelMatchesUpriv(): void
    {
        $upriv = (object)['id' => 10, 'level' => 3];
        $priv  = (object)['id' => 55, 'level' => 3];

        $this->stub->addRowResponse($upriv);
        $this->stub->addRowResponse($priv);
        $this->stub->addExecResponse(0, 1);

        $model = new Permission_model();
        // item level == upriv level == 3 → delete priv
        $model->pexec('articles', [['id_user' => 7, 'id_what' => 42, 'level' => 3]], 5);

        $sqls = $this->stub->queries();
        $delSqls = array_filter($sqls, fn($s) => str_starts_with(trim($s), 'DELETE'));
        $this->assertCount(1, $delSqls, 'Exactly one DELETE must be issued');
        $this->assertStringContainsString('id = 55', array_values($delSqls)[0]);
    }

    /**
     * Branch: priv does NOT exist, upriv.level differs from item level → INSERT a new priv.
     */
    public function testPexecInsertsWhenPrivAbsentAndLevelsDiffer(): void
    {
        $upriv = (object)['id' => 10, 'level' => 2];

        $this->stub->addRowResponse($upriv);
        $this->stub->addRowResponse(false);  // get_priv() returns false → no existing priv
        $this->stub->addExecResponse(99, 1);

        $model = new Permission_model();
        $model->pexec('articles', [['id_user' => 7, 'id_what' => 42, 'level' => 3]], 5);

        $sqls = $this->stub->queries();
        $insSqls = array_filter($sqls, fn($s) => str_starts_with(trim($s), 'INSERT'));
        $this->assertCount(1, $insSqls, 'Exactly one INSERT must be issued');
        $this->assertStringContainsString('level, xon', array_values($insSqls)[0]);
    }

    /**
     * Branch: priv does NOT exist, upriv.level already equals item level → no-op, returns [0,1].
     */
    public function testPexecNoOpWhenPrivAbsentAndLevelAlreadyMatches(): void
    {
        $upriv = (object)['id' => 10, 'level' => 3];

        $this->stub->addRowResponse($upriv);
        $this->stub->addRowResponse(false);  // no existing priv

        $model = new Permission_model();
        // item level == upriv level == 3 → nothing to do
        $result = $model->pexec('articles', [['id_user' => 7, 'id_what' => 42, 'level' => 3]], 5);

        $this->assertSame([0, 1], $result, 'No-op must return [0, 1]');
        $sqls = $this->stub->queries();
        $writeSqls = array_filter($sqls, fn($s) => preg_match('/^(INSERT|UPDATE|DELETE)/i', trim($s)));
        $this->assertCount(0, $writeSqls, 'No write SQL must be issued');
    }
}
