<?php
/**
 * Tests for X4Pagination_helper
 *
 * Only covers paginate() — the pure array-slicing method.
 * HTML-generating methods (pager, tw_pager, etc.) depend on i18n constants
 * (_FOUND, _ITEMS, _PAGE …) and X4Route_core::$query_string; those are
 * better exercised in a full rendering/integration context.
 *
 * Note: always pass an explicit $items_per_page > 0 so paginate() never
 * reads the PP constant (which is undefined in the unit-test environment).
 */

use PHPUnit\Framework\TestCase;
use X3CMS\X4Pagination_helper;
use X3CMS\X4Route_core;

class PaginationHelperTest extends TestCase
{
    // ------------------------------------------------------------------
    // paginate() — basic slicing
    // ------------------------------------------------------------------

    public function testPaginateReturnsCorrectSliceForFirstPage(): void
    {
        $items = range(1, 10);
        [$slice, $info] = X4Pagination_helper::paginate($items, 0, 3);

        $this->assertSame([1, 2, 3], $slice);
    }

    public function testPaginateReturnsCorrectSliceForSecondPage(): void
    {
        $items = range(1, 10);
        [$slice, $info] = X4Pagination_helper::paginate($items, 1, 3);

        $this->assertSame([4, 5, 6], $slice);
    }

    public function testPaginateLastPageMayHaveFewerItems(): void
    {
        // 10 items, 3 per page → page 3 (index 3) has 1 item
        $items = range(1, 10);
        [$slice, $info] = X4Pagination_helper::paginate($items, 3, 3);

        $this->assertSame([10], $slice);
    }

    // ------------------------------------------------------------------
    // paginate() — info tuple [pages, active_page, total]
    // ------------------------------------------------------------------

    public function testPaginateInfoTotalPages(): void
    {
        $items = range(1, 10);
        [, $info] = X4Pagination_helper::paginate($items, 0, 3);

        // ceil(10/3) = 4 pages  (ceil returns float, cast for strict comparison)
        $this->assertSame(4, (int) $info[0]);
    }

    public function testPaginateInfoActivePage(): void
    {
        $items = range(1, 10);
        [, $info] = X4Pagination_helper::paginate($items, 2, 3);

        $this->assertSame(2, $info[1]);
    }

    public function testPaginateInfoTotalItems(): void
    {
        $items = range(1, 10);
        [, $info] = X4Pagination_helper::paginate($items, 0, 3);

        $this->assertSame(10, $info[2]);
    }

    // ------------------------------------------------------------------
    // paginate() — edge cases
    // ------------------------------------------------------------------

    public function testPaginateEmptyArrayReturnsEmptySlice(): void
    {
        [$slice, $info] = X4Pagination_helper::paginate([], 0, 5);

        $this->assertSame([], $slice);
        $this->assertSame(0, $info[2]);   // 0 total items
    }

    public function testPaginateExactFitSinglePage(): void
    {
        $items = range(1, 5);
        [$slice, $info] = X4Pagination_helper::paginate($items, 0, 5);

        $this->assertSame([1, 2, 3, 4, 5], $slice);
        $this->assertSame(1, (int) $info[0]);   // 1 page
    }

    public function testPaginateSingleItemPerPage(): void
    {
        $items = ['a', 'b', 'c'];
        [$slice, $info] = X4Pagination_helper::paginate($items, 1, 1);

        $this->assertSame(['b'], $slice);
        $this->assertSame(3, (int) $info[0]);   // 3 pages
    }

    public function testPaginatePageBeyondRangeReturnsEmptySlice(): void
    {
        $items = range(1, 5);
        [$slice,] = X4Pagination_helper::paginate($items, 99, 5);

        $this->assertSame([], $slice);
    }
}
