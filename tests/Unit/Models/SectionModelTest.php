<?php
/**
 * Unit tests for Section_model.
 *
 * Covers:
 *   get_max_pos()
 *     - Returns int cast of query_var
 *     - Returns 0 when DB returns false
 *
 *   count_default_sections()
 *     - Returns int cast of COUNT(*)
 *
 *   get_articles()  (json-encoded bid list → one query_row per bid)
 *     - Empty JSON array '[]' → returns [] without any queries
 *     - JSON with one bid → fires one query, includes bid and row in result
 *     - Query returns false for a bid → that bid is skipped (not in result)
 *     - Two bids, both found → returns two rows
 *
 *   get_template_data()  (field allowlist)
 *     - Valid field 'settings' → fires query_var
 *     - Valid field '*'        → fires query_row
 *     - Invalid field 'DROP'  → returns null (no query)
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'cms/models/Section_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Section_model;
use X3CMS\X4Model_core;

class SectionModelTest extends TestCase
{
    private X4StubDb $stub;
    private Section_model $model;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();
        X4Model_core::setTestDb($this->stub);
        $this->model = new Section_model();
    }

    protected function tearDown(): void
    {
        X4Model_core::setTestDb(null);
        $this->stub->reset();
    }

    // -------------------------------------------------------------------------
    // get_max_pos()
    // -------------------------------------------------------------------------

    public function testGetMaxPosReturnsInt(): void
    {
        $this->stub->addVarResponse(5);
        $result = $this->model->get_max_pos(1, 10);
        $this->assertIsInt($result);
        $this->assertSame(5, $result);
    }

    public function testGetMaxPosReturnsZeroWhenDbReturnsFalse(): void
    {
        $this->stub->addVarResponse(false);
        $this->assertSame(0, $this->model->get_max_pos(1, 10));
    }

    public function testGetMaxPosCastsStringToInt(): void
    {
        $this->stub->addVarResponse('3');
        $result = $this->model->get_max_pos(1, 10);
        $this->assertIsInt($result);
        $this->assertSame(3, $result);
    }

    public function testGetMaxPosPassesIdPageToSql(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->get_max_pos(1, 77);
        $this->assertStringContainsString('77', $this->stub->lastQuery());
    }

    // -------------------------------------------------------------------------
    // count_default_sections()
    // -------------------------------------------------------------------------

    public function testCountDefaultSectionsReturnsInt(): void
    {
        $this->stub->addVarResponse(2);
        $result = $this->model->count_default_sections(5);
        $this->assertIsInt($result);
        $this->assertSame(2, $result);
    }

    public function testCountDefaultSectionsPassesIdPageToSql(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->count_default_sections(42);
        $this->assertStringContainsString('42', $this->stub->lastQuery());
    }

    public function testCountDefaultSectionsQueryContainsLockedKey(): void
    {
        $this->stub->addVarResponse(0);
        $this->model->count_default_sections(1);
        $this->assertStringContainsString('locked', $this->stub->lastQuery());
    }

    // -------------------------------------------------------------------------
    // get_articles()
    // -------------------------------------------------------------------------

    public function testGetArticlesEmptyJsonReturnsEmptyArray(): void
    {
        $result = $this->model->get_articles(1, 'en', '[]');
        $this->assertSame([], $result);
        $this->assertCount(0, $this->stub->queries());
    }

    public function testGetArticlesOneBidFoundReturnsOneRow(): void
    {
        $row = (object)['id' => 1, 'bid' => 'abc123'];
        $this->stub->addRowResponse($row);
        $result = $this->model->get_articles(1, 'en', '["abc123"]');
        $this->assertCount(1, $result);
        $this->assertSame($row, $result[0]);
    }

    public function testGetArticlesOneBidNotFoundReturnsEmpty(): void
    {
        $this->stub->addRowResponse(false);
        $result = $this->model->get_articles(1, 'en', '["missing-bid"]');
        $this->assertSame([], $result);
    }

    public function testGetArticlesTwoBidsBothFoundReturnsBothRows(): void
    {
        $row1 = (object)['id' => 1, 'bid' => 'bid-a'];
        $row2 = (object)['id' => 2, 'bid' => 'bid-b'];
        $this->stub->addRowResponse($row1);
        $this->stub->addRowResponse($row2);
        $result = $this->model->get_articles(1, 'en', '["bid-a","bid-b"]');
        $this->assertCount(2, $result);
    }

    public function testGetArticlesFiresOneQueryPerBid(): void
    {
        $this->stub->addRowResponse(false);
        $this->stub->addRowResponse(false);
        $this->stub->addRowResponse(false);
        $this->model->get_articles(1, 'en', '["b1","b2","b3"]');
        $this->assertCount(3, $this->stub->queries());
    }

    public function testGetArticlesBidAppearsInSql(): void
    {
        $this->stub->addRowResponse(false);
        $this->model->get_articles(1, 'en', '["unique-bid-xyz"]');
        $this->assertStringContainsString('unique-bid-xyz', $this->stub->lastQuery());
    }

    // -------------------------------------------------------------------------
    // get_template_data()
    // -------------------------------------------------------------------------

    public function testGetTemplateDataWithValidSettingsFieldFiresQuery(): void
    {
        $this->stub->addVarResponse('{}');
        $result = $this->model->get_template_data(1, 'settings');
        $this->assertCount(1, $this->stub->queries());
        $this->assertSame('{}', $result);
    }

    public function testGetTemplateDataWithStarFieldFiresQueryRow(): void
    {
        $row = (object)['id' => 1, 'sections' => 3];
        $this->stub->addRowResponse($row);
        $result = $this->model->get_template_data(1, '*');
        $this->assertSame($row, $result);
    }

    public function testGetTemplateDataWithInvalidFieldReturnsNullWithoutQuery(): void
    {
        $result = $this->model->get_template_data(1, 'DROP TABLE foo');
        $this->assertNull($result);
        $this->assertCount(0, $this->stub->queries());
    }

    public function testGetTemplateDataPassesIdPageToSql(): void
    {
        $this->stub->addVarResponse('');
        $this->model->get_template_data(55, 'sections');
        $this->assertStringContainsString('55', $this->stub->lastQuery());
    }
}
