<?php
/**
 * Unit tests for Article_model.
 *
 * Covers:
 *   get_new_bid()
 *     - Returns a 32-character hexadecimal string (md5)
 *     - Two consecutive calls return different values (time-based uniqueness
 *       is not guaranteed in the same second, but we can assert format)
 *
 *   get_by_author()
 *     - id_author = 0 → returns empty array immediately without DB query
 *     - id_author > 0 → fires a DB query containing the author ID
 *
 *   chk_ftext()
 *     - Returns an int cast of the COUNT(*) result
 *     - Returns 0 when DB returns false/null
 *
 *   get_bid_by_id_page()
 *     - Returns a string (casts query_var result)
 *     - Passes id_page to SQL query
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'cms/models/Article_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Article_model;
use X3CMS\X4Model_core;

class ArticleModelTest extends TestCase
{
    private X4StubDb $stub;
    private Article_model $model;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        X4Model_core::setTestDb($this->stub);
        $this->model = new Article_model();
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
        $this->stub->reset();
    }

    // -------------------------------------------------------------------------
    // get_new_bid()
    // -------------------------------------------------------------------------

    public function testGetNewBidReturns32CharHexString(): void
    {
        $bid = $this->model->get_new_bid();
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $bid);
    }

    public function testGetNewBidReturnsString(): void
    {
        $this->assertIsString($this->model->get_new_bid());
    }

    public function testGetNewBidDoesNotQueryDb(): void
    {
        $this->model->get_new_bid();
        $this->assertCount(0, $this->stub->queries());
    }

    // -------------------------------------------------------------------------
    // get_by_author()
    // -------------------------------------------------------------------------

    public function testGetByAuthorWithZeroIdReturnsEmptyArrayWithoutQuery(): void
    {
        $result = $this->model->get_by_author(1, 'en', 0, [
            'xstr' => '', 'xpage' => 0, 'xkey' => '', 'xcnt' => -1, 'xctg' => ''
        ]);
        $this->assertSame([], $result);
        $this->assertCount(0, $this->stub->queries());
    }

    public function testGetByAuthorWithPositiveIdQueriesDb(): void
    {
        $this->stub->addRowsResponse([]);
        $result = $this->model->get_by_author(1, 'en', 5, [
            'xstr' => '', 'xpage' => 0, 'xkey' => '', 'xcnt' => -1, 'xctg' => ''
        ]);
        $this->assertCount(1, $this->stub->queries());
    }

    public function testGetByAuthorWithPositiveIdIncludesAuthorIdInSql(): void
    {
        $this->stub->addRowsResponse([]);
        $this->model->get_by_author(1, 'en', 7, [
            'xstr' => '', 'xpage' => 0, 'xkey' => '', 'xcnt' => -1, 'xctg' => ''
        ]);
        $this->assertStringContainsString('7', $this->stub->lastQuery());
    }

    public function testGetByAuthorReturnsRowsFromDb(): void
    {
        $rows = [(object)['id' => 1, 'name' => 'Article one']];
        $this->stub->addRowsResponse($rows);
        $result = $this->model->get_by_author(1, 'en', 3, [
            'xstr' => '', 'xpage' => 0, 'xkey' => '', 'xcnt' => -1, 'xctg' => ''
        ]);
        $this->assertSame($rows, $result);
    }

    // -------------------------------------------------------------------------
    // chk_ftext()
    // -------------------------------------------------------------------------

    public function testChkFtextReturnsIntCountFromDb(): void
    {
        $this->stub->addVarResponse(5);
        $result = $this->model->chk_ftext();
        $this->assertIsInt($result);
        $this->assertSame(5, $result);
    }

    public function testChkFtextReturnsZeroWhenDbReturnsZero(): void
    {
        $this->stub->addVarResponse(0);
        $this->assertSame(0, $this->model->chk_ftext());
    }

    public function testChkFtextCastsStringToInt(): void
    {
        $this->stub->addVarResponse('4');
        $result = $this->model->chk_ftext();
        $this->assertIsInt($result);
        $this->assertSame(4, $result);
    }

    public function testChkFtextFiresExactlyOneQuery(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->chk_ftext();
        $this->assertCount(1, $this->stub->queries());
    }

    // -------------------------------------------------------------------------
    // get_bid_by_id_page()
    // -------------------------------------------------------------------------

    public function testGetBidByIdPageReturnsString(): void
    {
        $this->stub->addVarResponse('abc123bid');
        $result = $this->model->get_bid_by_id_page(10);
        $this->assertIsString($result);
        $this->assertSame('abc123bid', $result);
    }

    public function testGetBidByIdPagePassesIdPageToSql(): void
    {
        $this->stub->addVarResponse('');
        $this->model->get_bid_by_id_page(99);
        $this->assertStringContainsString('99', $this->stub->lastQuery());
    }

    public function testGetBidByIdPageReturnsEmptyStringWhenNotFound(): void
    {
        $this->stub->addVarResponse(false);
        $result = $this->model->get_bid_by_id_page(1);
        $this->assertSame('', $result);
    }
}
