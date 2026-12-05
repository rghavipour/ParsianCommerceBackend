<?php

namespace Tests\Feature\Admin;

use App\Enums\CategorySegment;
use App\Enums\ErrorCode;
use App\Enums\SmsStatus;
use App\Enums\UserRole;
use App\Exceptions\DomainException;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Provinces\Pages\EditProvince;
use App\Filament\Resources\Provinces\Pages\ListProvinces;
use App\Filament\Resources\Provinces\ProvinceResource;
use App\Filament\Resources\Provinces\RelationManagers\CitiesRelationManager;
use App\Filament\Resources\SmsLogs\Pages\ListSmsLogs;
use App\Filament\Resources\SmsLogs\SmsLogResource;
use App\Filament\Resources\Units\Pages\ManageUnits;
use App\Filament\Resources\Units\UnitResource;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Widgets\CatalogOverviewWidget;
use App\Filament\Widgets\CatalogSegmentChartWidget;
use App\Filament\Widgets\DashboardHeroWidget;
use App\Filament\Widgets\LatestProductsWidget;
use App\Filament\Widgets\RecentSmsLogsWidget;
use App\Filament\Widgets\SmsActivityChartWidget;
use App\Jobs\Sms\SendSmsJob;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\City;
use App\Models\Product;
use App\Models\Province;
use App\Models\SmsLog;
use App\Models\Unit;
use App\Models\User;
use App\Services\Admin\CatalogAdminService;
use App\Services\Admin\DashboardMetricsService;
use App\Services\Admin\UserAdminService;
use App\Services\Catalog\CategoryService;
use App\Services\Catalog\UnitService;
use App\Services\Geography\GeographyService;
use Filament\Widgets\AccountWidget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_panel_access_control_enforces_staff_role_and_active_status(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');

        $loginResponse = $this->get('/admin/login');
        $loginResponse
            ->assertOk()
            ->assertSee('parsian-mark.svg', false)
            ->assertSee('login-bg.jpg', false)
            ->assertSee('Vazirmatn', false);

        $customer = User::factory()->create();
        $this->actingAs($customer)
            ->get('/admin')
            ->assertForbidden();

        $inactiveAdmin = User::factory()->admin()->inactive()->create();
        $this->actingAs($inactiveAdmin)
            ->get('/admin')
            ->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSeeLivewire(DashboardHeroWidget::class)
            ->assertSeeLivewire(CatalogOverviewWidget::class)
            ->assertSeeLivewire(SmsActivityChartWidget::class)
            ->assertSeeLivewire(CatalogSegmentChartWidget::class)
            ->assertSeeLivewire(LatestProductsWidget::class)
            ->assertSeeLivewire(RecentSmsLogsWidget::class)
            ->assertDontSeeLivewire(AccountWidget::class);
    }

    public function test_dashboard_hero_shows_greeting_and_role_scoped_quick_actions(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Hero Admin']);

        Livewire::actingAs($admin)
            ->test(DashboardHeroWidget::class)
            ->assertOk()
            ->assertSee('Hero Admin')
            ->assertSee(ProductResource::getUrl('create'), false)
            ->assertSee(SmsLogResource::getUrl('index'), false);

        $finance = User::factory()->finance()->create();

        Livewire::actingAs($finance)
            ->test(DashboardHeroWidget::class)
            ->assertOk()
            ->assertDontSee(ProductResource::getUrl('create'), false)
            ->assertSee(SmsLogResource::getUrl('index'), false);
    }

    public function test_dashboard_metrics_build_zero_filled_daily_series_and_segment_totals(): void
    {
        Carbon::setTestNow('2026-12-10 12:00:00');

        $industrial = Category::factory()->create();
        $automotive = Category::factory()->automotive()->create();

        $todayProduct = Product::factory()->create();
        $todayProduct->categories()->attach([$industrial->id, $automotive->id]);
        Product::factory()->create(['created_at' => now()->subDays(2)])->categories()->attach($industrial->id);
        Product::factory()->inactive()->create()->categories()->attach($automotive->id);
        Product::factory()->create(['created_at' => now()->subDays(30)]);

        foreach ([SmsStatus::Failed, SmsStatus::Failed, SmsStatus::Sent] as $status) {
            SmsLog::query()->create([
                'mobile' => '09120003333',
                'template_name' => 'otp-login',
                'params' => [],
                'status' => $status,
                'retry_count' => 0,
                'created_at' => now(),
            ]);
        }

        $metrics = app(DashboardMetricsService::class);

        $products = $metrics->dailyProductCreations(7);
        $this->assertCount(7, $products);
        $this->assertSame('2026-12-04', array_key_first($products));
        $this->assertSame(2, $products['2026-12-10']);
        $this->assertSame(1, $products['2026-12-08']);
        $this->assertSame(0, $products['2026-12-09']);

        $smsSeries = $metrics->dailySmsCountsByStatus(14);
        $this->assertSame([SmsStatus::Pending->value, SmsStatus::Sent->value, SmsStatus::Failed->value], array_keys($smsSeries));
        $this->assertSame(2, $smsSeries[SmsStatus::Failed->value]['2026-12-10']);
        $this->assertSame(1, $smsSeries[SmsStatus::Sent->value]['2026-12-10']);
        $this->assertSame(0, array_sum($smsSeries[SmsStatus::Pending->value]));

        $this->assertSame(['industrial' => 2, 'automotive' => 1], $metrics->activeProductsBySegment());

        Carbon::setTestNow();
    }

    public function test_dashboard_widgets_render_with_data_and_empty_states(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(RecentSmsLogsWidget::class)
            ->assertOk()
            ->assertSee(__('admin.widgets.recent_sms_empty'));

        $product = Product::factory()->create();

        Livewire::actingAs($admin)
            ->test(LatestProductsWidget::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$product]);

        Livewire::actingAs($admin)->test(SmsActivityChartWidget::class)->assertOk();
        Livewire::actingAs($admin)->test(CatalogSegmentChartWidget::class)->assertOk();
        Livewire::actingAs($admin)->test(CatalogOverviewWidget::class)->assertOk();
    }

    public function test_branding_config_dynamically_updates_login_and_panel_assets(): void
    {
        config([
            'parsian_branding.name' => 'Parsian Fasteners Custom',
            'parsian_branding.logo.light' => 'images/brand/client-custom-logo.svg',
            'parsian_branding.login.background' => 'images/brand/custom-bg.jpg',
            'parsian_branding.colors.primary' => '#0F4C81',
        ]);

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Parsian Fasteners Custom')
            ->assertSee('images/brand/client-custom-logo.svg', false)
            ->assertSee('images/brand/custom-bg.jpg', false);
    }

    public function test_role_based_resource_access_matrix(): void
    {
        $admin = User::factory()->admin()->create();
        $vendor = User::factory()->vendor()->create();
        $finance = User::factory()->finance()->create();

        $this->actingAs($admin);
        $this->get(ProductResource::getUrl('index'))->assertOk();
        $this->get(CategoryResource::getUrl('index'))->assertOk();
        $this->get(UnitResource::getUrl('index'))->assertOk();
        $this->get(ProvinceResource::getUrl('index'))->assertOk();
        $this->get(UserResource::getUrl('index'))->assertOk();
        $this->get(SmsLogResource::getUrl('index'))->assertOk();

        $this->actingAs($vendor);
        $this->get(ProductResource::getUrl('index'))->assertOk();
        $this->get(CategoryResource::getUrl('index'))->assertOk();
        $this->get(UnitResource::getUrl('index'))->assertOk();
        $this->get(SmsLogResource::getUrl('index'))->assertOk();
        $this->get(ProvinceResource::getUrl('index'))->assertForbidden();
        $this->get(UserResource::getUrl('index'))->assertForbidden();

        $this->actingAs($finance);
        $this->get(SmsLogResource::getUrl('index'))->assertOk();
        $this->get(ProductResource::getUrl('index'))->assertForbidden();
        $this->get(CategoryResource::getUrl('index'))->assertForbidden();
        $this->get(UnitResource::getUrl('index'))->assertForbidden();
        $this->get(ProvinceResource::getUrl('index'))->assertForbidden();
        $this->get(UserResource::getUrl('index'))->assertForbidden();
    }

    public function test_catalog_admin_rules_and_cache_invalidation(): void
    {
        $vendor = User::factory()->vendor()->create();
        $catalogAdminService = app(CatalogAdminService::class);

        $parentCategory = Category::factory()->create([
            'segment' => CategorySegment::Industrial,
            'title' => 'Industrial Bolts',
            'slug' => 'industrial-bolts',
        ]);
        $childCategory = Category::factory()->create([
            'parent_id' => $parentCategory->id,
            'segment' => CategorySegment::Industrial,
            'title' => 'Hex Bolts',
            'slug' => 'hex-bolts',
        ]);
        $autoCategory = Category::factory()->automotive()->create([
            'title' => 'Pride Fasteners',
            'slug' => 'pride-fasteners',
        ]);

        $unitInUse = Unit::factory()->create(['title' => 'بسته تست', 'symbol' => 'pack']);
        $unusedUnit = Unit::factory()->create(['title' => 'واحد اضافه', 'symbol' => 'extra']);
        $product = Product::factory()->create();

        $catalogAdminService->syncProductRelations(
            $product,
            [$parentCategory->id, $autoCategory->id],
            $parentCategory->id,
            [
                ['unit_id' => $unitInUse->id, 'is_default' => true, 'conversion_rate' => 25],
            ],
        );

        $this->assertDatabaseHas('category_product', [
            'product_id' => $product->id,
            'category_id' => $parentCategory->id,
            'is_primary' => true,
        ]);
        $this->assertDatabaseHas('product_unit', [
            'product_id' => $product->id,
            'unit_id' => $unitInUse->id,
            'is_default' => true,
        ]);

        // Category delete protection and cycle/segment guards
        try {
            $catalogAdminService->deleteCategory($parentCategory);
            $this->fail('Expected DomainException when deleting parent category with children.');
        } catch (DomainException $exception) {
            $this->assertSame(ErrorCode::InvalidState, $exception->errorCode);
        }

        try {
            $catalogAdminService->assertValidCategoryParent($parentCategory, $childCategory->id, CategorySegment::Industrial);
            $this->fail('Expected DomainException on category cycle.');
        } catch (DomainException $exception) {
            $this->assertSame(ErrorCode::ValidationError, $exception->errorCode);
        }

        try {
            $catalogAdminService->assertValidCategoryParent(null, $autoCategory->id, CategorySegment::Industrial);
            $this->fail('Expected DomainException on category segment mismatch.');
        } catch (DomainException $exception) {
            $this->assertSame(ErrorCode::ValidationError, $exception->errorCode);
        }

        // Category creation via Livewire clears CategoryService cache
        Cache::put('parsian:catalog:categories:all', ['stale'], 60);
        Livewire::actingAs($vendor)
            ->test(CreateCategory::class)
            ->fillForm([
                'title' => 'Nuts',
                'slug' => 'nuts-test',
                'segment' => CategorySegment::Industrial->value,
                'parent_id' => $parentCategory->id,
                'display_order' => 3,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertFalse(Cache::has('parsian:catalog:categories:all'));
        $this->assertDatabaseHas('categories', ['slug' => 'nuts-test', 'parent_id' => $parentCategory->id]);

        // Unit create via ManageUnits + safe delete-or-deactivate rule
        app(UnitService::class)->getActiveUnits();
        $this->assertTrue(Cache::has('parsian:catalog:units'));

        Livewire::actingAs($vendor)
            ->test(ManageUnits::class)
            ->callAction('create', data: [
                'title' => 'حلقه',
                'symbol' => 'ring',
                'is_active' => true,
            ])
            ->assertHasNoActionErrors();

        $this->assertFalse(Cache::has('parsian:catalog:units'));
        $this->assertFalse($catalogAdminService->deleteOrDeactivateUnit($unitInUse));
        $this->assertFalse((bool) $unitInUse->fresh()?->is_active);
        $this->assertTrue($catalogAdminService->deleteOrDeactivateUnit($unusedUnit));
        $this->assertDatabaseMissing('units', ['id' => $unusedUnit->id]);

        // Soft-deleting product removes it from active inquiry carts
        $cart = Cart::query()->create(['user_id' => $vendor->id]);
        $cartItem = CartItem::query()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'unit_id' => $unitInUse->id,
            'quantity' => 5,
        ]);

        $catalogAdminService->softDeleteProduct($product);

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertDatabaseMissing('cart_items', ['id' => $cartItem->id]);

        Livewire::actingAs($vendor)
            ->test(ListCategories::class)
            ->assertCanSeeTableRecords([$parentCategory, $childCategory]);
    }

    public function test_geography_admin_forbids_deletion_and_clears_cache(): void
    {
        $admin = User::factory()->admin()->create();
        $province = Province::factory()->create([
            'name' => 'تهران',
            'slug' => 'tehran',
            'is_active' => true,
        ]);
        $city = City::factory()->create([
            'province_id' => $province->id,
            'name' => 'تهران',
            'is_active' => true,
        ]);

        $this->assertFalse(ProvinceResource::canDelete($province));
        $this->assertFalse(ProvinceResource::canDeleteAny());

        app(GeographyService::class)->getActiveProvinces();
        app(GeographyService::class)->getActiveCitiesByProvince($province->id);
        $this->assertTrue(Cache::has('parsian:geo:provinces'));
        $this->assertTrue(Cache::has("parsian:geo:province:{$province->id}:cities"));

        Livewire::actingAs($admin)
            ->test(ListProvinces::class)
            ->assertCanSeeTableRecords([$province])
            ->assertTableActionDoesNotExist('delete', record: $province)
            ->callTableAction('toggle_active', $province);

        $this->assertFalse((bool) $province->fresh()?->is_active);
        $this->assertFalse(Cache::has('parsian:geo:provinces'));
        $this->assertFalse(Cache::has("parsian:geo:province:{$province->id}:cities"));

        Livewire::actingAs($admin)
            ->test(EditProvince::class, ['record' => $province->getRouteKey()])
            ->assertActionDoesNotExist('delete')
            ->fillForm(['is_active' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        app(GeographyService::class)->getActiveCitiesByProvince($province->id);

        Livewire::actingAs($admin)
            ->test(CitiesRelationManager::class, [
                'ownerRecord' => $province,
                'pageClass' => EditProvince::class,
            ])
            ->assertCanSeeTableRecords([$city])
            ->assertTableActionDoesNotExist('delete', record: $city)
            ->callTableAction('create', data: [
                'name' => 'شمیرانات',
                'sort_order' => 2,
                'is_active' => true,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('cities', [
            'province_id' => $province->id,
            'name' => 'شمیرانات',
        ]);
        $this->assertFalse(Cache::has("parsian:geo:province:{$province->id}:cities"));
    }

    public function test_user_admin_enforces_self_and_last_admin_guards_and_token_revocation(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->vendor()->create(['mobile' => '09123334455']);
        $target->createToken('api-test');
        $this->assertSame(1, $target->tokens()->count());

        $this->assertFalse(UserResource::canDelete($target));
        $this->assertFalse(UserResource::canDeleteAny());

        // Self-demotion or self-deactivation is blocked in EditUser
        Livewire::actingAs($admin)
            ->test(EditUser::class, ['record' => $admin->getRouteKey()])
            ->fillForm([
                'role' => UserRole::Vendor->value,
                'is_active' => false,
            ])
            ->call('save');

        $admin->refresh();
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue($admin->is_active);

        // Last active admin protection at UserAdminService boundary
        try {
            app(UserAdminService::class)->updateUser($target, $admin, [
                'role' => UserRole::Vendor->value,
                'is_active' => false,
            ]);
            $this->fail('Expected DomainException when demoting the last active admin.');
        } catch (DomainException $exception) {
            $this->assertSame(ErrorCode::InvalidState, $exception->errorCode);
        }

        // Force logout revokes all Sanctum tokens
        Livewire::actingAs($admin)
            ->test(ListUsers::class)
            ->assertCanSeeTableRecords([$admin, $target])
            ->assertTableActionDoesNotExist('delete', record: $target)
            ->callTableAction('revoke_tokens', $target);

        $this->assertSame(0, $target->tokens()->count());
    }

    public function test_sms_log_monitoring_is_read_only_and_retries_only_failed_logs(): void
    {
        Queue::fake();

        $finance = User::factory()->finance()->create();
        $sentLog = SmsLog::query()->create([
            'mobile' => '09120001111',
            'template_name' => 'otp-login',
            'params' => ['code' => '***'],
            'status' => SmsStatus::Sent,
            'retry_count' => 0,
            'sent_at' => now(),
            'created_at' => now(),
        ]);
        $failedLog = SmsLog::query()->create([
            'mobile' => '09120002222',
            'template_name' => 'order-created',
            'params' => ['order_no' => 'ORD-1001'],
            'status' => SmsStatus::Failed,
            'error_details' => 'Gateway timeout',
            'retry_count' => 1,
            'created_at' => now(),
        ]);

        $this->assertFalse(SmsLogResource::canCreate());
        $this->assertFalse(SmsLogResource::canEdit($sentLog));
        $this->assertFalse(SmsLogResource::canDelete($sentLog));
        $this->assertFalse(SmsLogResource::canDeleteAny());

        Livewire::actingAs($finance)
            ->test(ListSmsLogs::class)
            ->assertCanSeeTableRecords([$sentLog, $failedLog])
            ->assertTableActionHidden('retry', $sentLog)
            ->assertTableActionVisible('retry', $failedLog)
            ->callTableAction('retry', $failedLog);

        $failedLog->refresh();
        $this->assertSame(SmsStatus::Pending, $failedLog->status);
        $this->assertNull($failedLog->error_details);
        Queue::assertPushed(SendSmsJob::class, fn (SendSmsJob $job): bool => $job->smsLogId === $failedLog->id);
    }
}
