<?php
/**
 * Unit tests for Area_model business logic.
 *
 * Covers get_my_areas():
 *   - Admin user (id_group = 1) keeps the admin area (id=1) in the list
 *   - Non-admin user (id_group > 1) has the admin area stripped
 *   - $id_area is preserved when the user holds that area in their list
 *   - $id_area falls back to the first available area when the user has no access
 *
 * Runs with the stub DB — no Docker needed.
 *
 * @group unit
 */

require_once PATH . 'system/core/X4Core_core.php';
require_once PATH . 'system/core/X4Model_core.php';
require_once PATH . 'tests/Support/X4StubDb.php';
require_once PATH . 'system/helpers/X4Array_helper.php';
require_once PATH . 'cms/models/Area_model.php';

use PHPUnit\Framework\TestCase;
use X3CMS\Area_model;
use X3CMS\X4Array_helper;
use X3CMS\X4Model_core;

class AreaModelTest extends TestCase
{
    private X4StubDb $stub;

    /** Two sample area rows: admin area (id=1) and a content area (id=2) */
    private function twoAreas(): array
    {
        return [
            (object)['id' => 1, 'name' => 'admin',   'private' => 0],
            (object)['id' => 2, 'name' => 'content',  'private' => 0],
        ];
    }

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
    // Admin vs non-admin filtering of area id=1
    // -------------------------------------------------------------------------

    public function testAdminUserKeepsAdminArea(): void
    {
        // get_areas() → query()
        $this->stub->addRowsResponse($this->twoAreas());
        // get_var() for id_group → query_var()
        $this->stub->addVarResponse(1);  // id_group = 1 = admin

        $model = (new Area_model())->set_user(5);
        [, $items] = $model->get_my_areas(1, 2);

        $this->assertArrayHasKey(1, $items, 'Admin area must remain visible for group-1 users');
        $this->assertArrayHasKey(2, $items);
    }

    public function testNonAdminUserLosesAdminArea(): void
    {
        $this->stub->addRowsResponse($this->twoAreas());
        $this->stub->addVarResponse(2);  // id_group = 2 = regular user

        $model = (new Area_model())->set_user(5);
        [, $items] = $model->get_my_areas(1, 2);

        $this->assertArrayNotHasKey(1, $items, 'Admin area must be stripped for non-admin users');
        $this->assertArrayHasKey(2, $items);
    }

    // -------------------------------------------------------------------------
    // $id_area preservation and fallback
    // -------------------------------------------------------------------------

    public function testIdAreaIsPreservedWhenUserHasAccess(): void
    {
        $this->stub->addRowsResponse($this->twoAreas());
        $this->stub->addVarResponse(1);  // admin user — sees both areas

        $model = (new Area_model())->set_user(5);
        [$id_area] = $model->get_my_areas(1, 2);

        $this->assertSame(2, $id_area, '$id_area must be returned unchanged when user has access');
    }

    public function testIdAreaFallsBackToFirstWhenUserLacksAccess(): void
    {
        // Only area id=2 is returned by get_areas (user has no access to id=3)
        $this->stub->addRowsResponse([
            (object)['id' => 2, 'name' => 'content', 'private' => 0],
        ]);
        $this->stub->addVarResponse(2);  // non-admin

        $model = (new Area_model())->set_user(5);
        // Request id_area=3 which is not in the list
        [$id_area] = $model->get_my_areas(1, 3);

        $this->assertSame(2, $id_area, '$id_area must reset to first available when user has no access to the requested area');
    }

    public function testIdAreaZeroIsReturnedAsZeroWhenUserHasNoAreas(): void
    {
        // Empty list — user has no areas at all.
        // When $id_area = 0 the fallback branch is skipped (guarded by `if ($id_area && ...)`),
        // so 0 is returned unchanged.
        $this->stub->addRowsResponse([]);
        $this->stub->addVarResponse(2);

        $model = (new Area_model())->set_user(5);
        [$id_area] = $model->get_my_areas(1, 0);

        $this->assertSame(0, $id_area, '$id_area must stay 0 when passed as 0 (fallback guard uses truthiness)');
    }

    // -------------------------------------------------------------------------
    // Return structure
    // -------------------------------------------------------------------------

    public function testGetMyAreasReturnsTwoElementArray(): void
    {
        $this->stub->addRowsResponse($this->twoAreas());
        $this->stub->addVarResponse(1);

        $model = (new Area_model())->set_user(5);
        $result = $model->get_my_areas(1, 2);

        $this->assertIsArray($result);
        $this->assertCount(2, $result, 'get_my_areas must always return [id_area, items]');
    }

    public function testGetMyAreasItemsAreIndexedById(): void
    {
        $this->stub->addRowsResponse($this->twoAreas());
        $this->stub->addVarResponse(1);

        $model = (new Area_model())->set_user(5);
        [, $items] = $model->get_my_areas(1, 2);

        // X4Array_helper::indicize() must have keyed items by 'id'
        foreach ($items as $key => $item) {
            $this->assertSame($key, $item->id, 'Items array must be keyed by area id');
        }
    }
}
