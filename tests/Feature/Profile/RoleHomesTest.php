<?php

namespace Tests\Feature\Profile;

use App\Enums\RoleName;
use App\Models\Conversation;
use App\Models\User;
use App\Support\Home\HomeHighlights;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// Developer 1: every role lands on a simple home (one next step, two numbers, a short to-do list).
class RoleHomesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(RoleSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->assignRole(RoleName::Admin);
        $this->seed(DemoDataSeeder::class);
    }

    private function demo(string $name): User
    {
        return User::where('email', "{$name}@demo.reloop.test")->firstOrFail();
    }

    public function test_dashboard_sends_admin_to_the_admin_home(): void
    {
        $this->actingAs($this->admin)->get('/dashboard')->assertRedirect(route('admin.home'));

        $this->actingAs($this->admin)->get(route('admin.home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Home')
                ->where('todo.verifications', 1) // collector2 is waiting
                ->has('todo.complaints')->has('todo.disputes')->has('todo.payments')
                ->where('stats.users', User::count())
                ->has('stats.kg_recycled'));
    }

    public function test_only_admins_open_the_admin_home(): void
    {
        $this->actingAs($this->demo('buyer'))->get(route('admin.home'))->assertForbidden();
    }

    public function test_every_demo_role_opens_its_home(): void
    {
        $homes = [
            'household' => 'Household/Collections/Index',
            'collector' => 'Collector/Dashboard',
            'recycler' => 'Recycler/Dashboard',
            'artisan' => 'Artisan/Dashboard',
            'buyer' => 'Buyer/Dashboard',
        ];

        foreach ($homes as $name => $component) {
            $user = $this->demo($name);
            $target = $this->actingAs($user)->get('/dashboard')->assertRedirect()->headers->get('Location');
            $this->actingAs($user)->get($target)->assertOk()->assertInertia(fn (Assert $page) => $page->component($component));
        }
    }

    public function test_household_and_buyer_homes_show_the_newest_product(): void
    {
        $this->actingAs($this->demo('household'))->get(route('household.collections.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('community_product.seller.name', $this->demo('artisan')->name)
                ->has('to_confirm.count'));

        $this->actingAs($this->demo('buyer'))->get(route('buyer.dashboard'))
            ->assertInertia(fn (Assert $page) => $page->has('community_product.title')->has('inbox.count'));
    }

    public function test_inbox_groups_unread_conversations_into_one_summary(): void
    {
        $seller = $this->demo('artisan'); // the demo chat is about the artisan's tote bags
        $conversation = Conversation::where('seller_id', $seller->id)->firstOrFail();
        $buyerName = $conversation->buyer->name;

        // Two more people ask about the same product.
        foreach (['Kofi Asare', 'Efua Mensah'] as $name) {
            $buyer = User::factory()->create(['name' => $name]);
            $otherConversation = Conversation::create(['listing_id' => $conversation->listing_id, 'buyer_id' => $buyer->id, 'seller_id' => $seller->id, 'status' => $conversation->status, 'last_message_at' => now()]);
            $otherConversation->messages()->create(['sender_id' => $buyer->id, 'body' => 'Is this still available?']);
        }
        $conversation->messages()->where('sender_id', '!=', $seller->id)->update(['read_at' => null]);

        $inbox = HomeHighlights::inbox($seller);

        $this->assertSame(3, $inbox['count']);
        $this->assertSame(3, $inbox['people_count']);
        $this->assertTrue($inbox['same_listing']);
        $this->assertNull($inbox['conversation_id'], 'Several conversations open the inbox, not one chat');
        $this->assertContains($buyerName, $inbox['people']);

        // Once read, nothing is left.
        Conversation::where('seller_id', $seller->id)->each(fn ($sellerConversation) => $sellerConversation->messages()->update(['read_at' => now()]));
        $this->assertSame(0, HomeHighlights::inbox($seller)['count']);
    }
}
