<?php

namespace Tests\Feature;

use App\Models\Design;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DesignShareTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_starts_sharing_and_gets_a_random_link(): void
    {
        $design = Design::factory()->create();

        $this->actingAs($design->user)->post(route('designs.share.store', $design));

        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{16}$/', $design->refresh()->share_slug);
    }

    public function test_sharing_again_gives_a_new_link(): void
    {
        $design = Design::factory()->create(['share_slug' => 'oldsharedlink123']);

        $this->actingAs($design->user)->post(route('designs.share.store', $design));

        $this->assertNotSame('oldsharedlink123', $design->refresh()->share_slug);
    }

    public function test_guest_sees_a_shared_design_without_the_owners_details(): void
    {
        $design = Design::factory()->create(['share_slug' => 'sharedlink123456']);

        $this->get(route('shared-designs.show', 'sharedlink123456'))
            ->assertOk()
            ->assertDontSee($design->user->email)
            ->assertInertia(fn (Assert $page) => $page
                ->component('SharedDesign')
                ->where('design', [
                    'name' => $design->name,
                    'parts' => $design->parts,
                    'selections' => $design->selections,
                ])
                ->where('remix.product', $design->product->slug)
                ->where('remix.selections', $design->selections)
            );
    }

    public function test_shared_design_cannot_be_reused_when_the_layout_has_changed(): void
    {
        $design = Design::factory()->create(['share_slug' => 'sharedlink123456']);
        $design->product->update(['parts' => []]);

        $this->get(route('shared-designs.show', 'sharedlink123456'))
            ->assertInertia(fn (Assert $page) => $page->where('remix', null));
    }

    public function test_owner_stops_sharing_and_the_link_stops_working(): void
    {
        $design = Design::factory()->create(['share_slug' => 'sharedlink123456']);

        $this->actingAs($design->user)->delete(route('designs.share.destroy', $design));

        $this->assertNull($design->refresh()->share_slug);
        $this->get(route('shared-designs.show', 'sharedlink123456'))->assertNotFound();
    }

    public function test_other_users_cannot_start_or_stop_sharing(): void
    {
        $design = Design::factory()->create(['share_slug' => 'sharedlink123456']);
        $this->actingAs(User::factory()->create());

        $this->post(route('designs.share.store', $design))->assertForbidden();
        $this->delete(route('designs.share.destroy', $design))->assertForbidden();

        $this->assertSame('sharedlink123456', $design->refresh()->share_slug);
    }
}
