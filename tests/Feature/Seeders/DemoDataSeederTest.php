<?php

namespace Tests\Feature\Seeders;

use App\Enums\OrderStatus;
use App\Enums\RoleName;
use App\Models\Listing;
use App\Models\MaterialLot;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(RoleSeeder::class);
        User::factory()->create()->assignRole(RoleName::Admin);
    }

    public function test_it_builds_one_account_per_role_and_a_full_plastic_journey(): void
    {
        $this->seed(DemoDataSeeder::class);

        foreach (RoleName::selfAssignable() as $role) {
            $this->assertTrue(User::where('email', 'like', '%@demo.reloop.test')->whereHas('roles', fn ($q) => $q->where('name', $role->value))->exists(), $role->value);
        }

        $recycler = User::where('email', 'recycler@demo.reloop.test')->firstOrFail();
        $artisan = User::where('email', 'artisan@demo.reloop.test')->firstOrFail();
        $this->assertTrue($recycler->isVerifiedFor(RoleName::Recycler));
        $this->assertTrue($artisan->isVerifiedFor(RoleName::Artisan));
        $this->assertFalse(User::where('email', 'collector2@demo.reloop.test')->firstOrFail()->isVerifiedFor(RoleName::Collector));
        $this->assertSame('Accra Plastics Recovery Ltd', $recycler->profile->business_name);
        Storage::disk('local')->assertExists($recycler->verifications()->first()->document_path);

        // Material moved recycler -> artisan through a completed, paid order.
        $this->assertSame('68.000', app(\App\Services\InventoryService::class)->availableQuantityForLot(MaterialLot::where('owner_id', $recycler->id)->firstOrFail()));
        $this->assertSame(1, MaterialLot::where('owner_id', $artisan->id)->count());
        $this->assertSame([OrderStatus::Completed, OrderStatus::AwaitingPayment], Order::orderBy('id')->get()->pluck('status')->all());
        $this->assertSame(2, Listing::where('status', 'active')->count());

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('password', $artisan->password));
    }

    public function test_running_it_twice_changes_nothing(): void
    {
        $this->seed(DemoDataSeeder::class);
        $users = User::count();
        $orders = Order::count();

        $this->seed(DemoDataSeeder::class);

        $this->assertSame($users, User::count());
        $this->assertSame($orders, Order::count());
    }

    public function test_it_refuses_to_run_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->expectException(RuntimeException::class);
        (new DemoDataSeeder)->run();
    }

    public function test_on_a_live_site_it_needs_the_switch_and_a_strong_password(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        config(['app.demo.allow_in_production' => true, 'app.demo.password' => 'password']);
        $this->assertStringContainsString('strong DEMO_PASSWORD', DemoDataSeeder::refusalReason());

        config(['app.demo.password' => 'Viva-Demo-2026!']);
        $this->assertNull(DemoDataSeeder::refusalReason());

        app(DemoDataSeeder::class)->run();
        $artisan = User::where('email', 'artisan@demo.reloop.test')->firstOrFail();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Viva-Demo-2026!', $artisan->password));
    }
}
