<?php
/**
 * Regression tests for the section_advanced() N+1 fix.
 *
 * Before the fix, section_advanced() fired one query_row() per article bid
 * (classic N+1 pattern).  After the fix it uses exactly two queries:
 *   1. SELECT all sections for the page
 *   2. SELECT all articles WHERE bid IN (…)
 *
 * These tests verify:
 *   - Query count is always 2 regardless of how many articles exist
 *   - Article ordering within each section matches the bid order stored in JSON
 *   - Sections with no bids return an empty articles array
 *   - A page with no sections at all returns []
 *
 * X4Site_model's constructor does heavy bootstrapping (DB, APC, route parsing),
 * so we bypass it with newInstanceWithoutConstructor() and inject the stub DB
 * and $now timestamp via ReflectionProperty.
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'system/core/X4Container_core.php';
require_once PATH . 'system/models/X4Site_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\X4Model_core;
use X3CMS\X4Site_model;

class SiteModelSectionAdvancedTest extends TestCase
{
    private X4StubDb $stub;
    private object $model;
    private ReflectionMethod $method;

    protected function setUp(): void
    {
        $this->stub = new X4StubDb();

        // Bypass constructor — we only need $this->db and $this->now
        $this->model = (new ReflectionClass(X4Site_model::class))
            ->newInstanceWithoutConstructor();

        // Inject stub DB into the protected $db property (declared on X4Model_core)
        $dbProp = new ReflectionProperty(X4Model_core::class, 'db');
        $dbProp->setAccessible(true);
        $dbProp->setValue($this->model, $this->stub);

        // Set $now to a fixed timestamp so date_in/date_out comparisons are stable.
        // $now is public on X4Site_model so no Reflection needed.
        $this->model->now = mktime(12, 0, 0, 1, 1, 2030);

        $this->method = new ReflectionMethod(X4Site_model::class, 'section_advanced');
        $this->method->setAccessible(true);
    }

    protected function tearDown(): void
    {
        $this->stub->reset();
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function makeSection(int $progressive, array $bids, array $settings = [], int $id_area = 2): object
    {
        return (object)[
            'progressive' => $progressive,
            'id_area'     => $id_area,
            'articles'    => empty($bids) ? null : json_encode($bids),
            'settings'    => empty($settings) ? null : json_encode($settings),
        ];
    }

    private function makeArticle(string $bid, int $id = 0): object
    {
        return (object)[
            'id'  => $id ?: crc32($bid),
            'bid' => $bid,
        ];
    }

    private function invoke(int $id_page): array
    {
        return $this->method->invoke($this->model, $id_page);
    }

    // -------------------------------------------------------------------------
    // Exactly 2 DB queries regardless of article count
    // -------------------------------------------------------------------------

    public function testExactlyTwoQueriesForMultipleSections(): void
    {
        // Section query → 2 sections with 3 bids total
        $this->stub->addRowsResponse([
            $this->makeSection(1, ['bid-a', 'bid-b']),
            $this->makeSection(2, ['bid-c']),
        ]);
        // Article bulk query → 3 articles
        $this->stub->addRowsResponse([
            $this->makeArticle('bid-a', 10),
            $this->makeArticle('bid-b', 20),
            $this->makeArticle('bid-c', 30),
        ]);

        $this->invoke(99);

        $this->assertCount(2, $this->stub->queries(),
            'section_advanced() must issue exactly 2 queries: sections + bulk articles');
    }

    public function testExactlyTwoQueriesEvenForTenArticles(): void
    {
        $bids = array_map(fn($n) => 'b'.$n, range(1, 10));
        $this->stub->addRowsResponse([$this->makeSection(1, $bids)]);
        $articles = array_map(fn($bid) => $this->makeArticle($bid), $bids);
        $this->stub->addRowsResponse($articles);

        $this->invoke(99);

        $this->assertCount(2, $this->stub->queries(),
            '10 articles must still produce exactly 2 queries');
    }

    // -------------------------------------------------------------------------
    // Article ordering preserves bid JSON order
    // -------------------------------------------------------------------------

    public function testArticleOrderMatchesBidJsonOrder(): void
    {
        $this->stub->addRowsResponse([
            $this->makeSection(1, ['bid-x', 'bid-y', 'bid-z']),
        ]);
        // Bulk query returns them in a different order (higher id first)
        $this->stub->addRowsResponse([
            $this->makeArticle('bid-z', 30),
            $this->makeArticle('bid-y', 20),
            $this->makeArticle('bid-x', 10),
        ]);

        $sections = $this->invoke(99);

        $articles = $sections[1]['a'];
        $this->assertCount(3, $articles);
        $this->assertSame('bid-x', $articles[0]->bid, 'First article must match first bid');
        $this->assertSame('bid-y', $articles[1]->bid, 'Second article must match second bid');
        $this->assertSame('bid-z', $articles[2]->bid, 'Third article must match third bid');
    }

    // -------------------------------------------------------------------------
    // Section with no bids yields empty articles array
    // -------------------------------------------------------------------------

    public function testSectionWithNoBidsYieldsEmptyArticles(): void
    {
        $this->stub->addRowsResponse([
            $this->makeSection(1, []),   // no articles
        ]);
        // No bulk query is fired when there are no bids;
        // prime an empty rows response just in case
        $this->stub->addRowsResponse([]);

        $sections = $this->invoke(99);

        $this->assertArrayHasKey(1, $sections);
        $this->assertEmpty($sections[1]['a'], 'Section with no bids must have empty articles');
        // Only 1 query should fire (sections only; no bulk needed)
        $this->assertCount(1, $this->stub->queries());
    }

    // -------------------------------------------------------------------------
    // Page with no sections returns empty array
    // -------------------------------------------------------------------------

    public function testPageWithNoSectionsReturnsEmptyArray(): void
    {
        $this->stub->addRowsResponse([]);   // no sections

        $sections = $this->invoke(99);

        $this->assertSame([], $sections);
        // Only the sections query should have fired
        $this->assertCount(1, $this->stub->queries());
    }

    // -------------------------------------------------------------------------
    // Section settings are preserved
    // -------------------------------------------------------------------------

    public function testSectionSettingsArePreserved(): void
    {
        $this->stub->addRowsResponse([
            $this->makeSection(1, ['bid-a'], ['columns' => 3, 'width' => 'container']),
        ]);
        $this->stub->addRowsResponse([$this->makeArticle('bid-a')]);

        $sections = $this->invoke(99);

        $this->assertSame(3,           $sections[1]['s']['columns']);
        $this->assertSame('container', $sections[1]['s']['width']);
    }

    // -------------------------------------------------------------------------
    // Duplicate bids across sections fetch each article once
    // -------------------------------------------------------------------------

    public function testDuplicateBidsAcrossSectionsDoNotDoubleQuery(): void
    {
        // Same bid appears in two sections (unusual but not impossible)
        $this->stub->addRowsResponse([
            $this->makeSection(1, ['shared-bid']),
            $this->makeSection(2, ['shared-bid']),
        ]);
        $this->stub->addRowsResponse([$this->makeArticle('shared-bid', 5)]);

        $sections = $this->invoke(99);

        // Both sections see the article
        $this->assertCount(1, $sections[1]['a']);
        $this->assertCount(1, $sections[2]['a']);
        $this->assertSame('shared-bid', $sections[1]['a'][0]->bid);
        // Still only 2 queries total
        $this->assertCount(2, $this->stub->queries());
    }
}
