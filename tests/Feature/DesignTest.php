<?php

namespace Tests\Feature;

use App\Models\Design;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_save_a_design(): void
    {
        $product = Product::factory()->create();

        $response = $this->post(route('designs.store'), [
            'name' => 'Desain tamu',
            'product' => $product->slug,
            'selections' => ['r0-k0' => '#ff0000'],
        ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseCount('designs', 0);
    }

    public function test_user_saves_a_design_with_a_copy_of_the_product_layout(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $response = $this->actingAs($user)->post(route('designs.store'), [
            'name' => 'Desain pertama',
            'product' => $product->slug,
            'selections' => ['r0-k0' => '#ff0000', 'case' => '#000000'],
        ]);

        $design = Design::sole();
        $response->assertRedirect(route('designs.show', $design));
        $this->assertTrue($design->user->is($user));
        $this->assertTrue($design->product->is($product));
        $this->assertSame('Desain pertama', $design->name);
        $this->assertSame(['r0-k0' => '#ff0000', 'case' => '#000000'], $design->selections);
        $this->assertSame($product->parts, $design->parts);
    }

    public function test_saving_rejects_colors_that_are_not_hex_or_keys_that_are_not_in_the_layout(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)
            ->post(route('designs.store'), [
                'name' => 'Salah',
                'product' => $product->slug,
                'selections' => ['r0-k0' => 'red', 'r9-k9' => '#ff0000'],
            ])
            ->assertSessionHasErrors(['selections', 'selections.r0-k0']);

        $this->assertDatabaseCount('designs', 0);
    }

    public function test_saving_as_new_keeps_the_layout_of_the_design_it_copies(): void
    {
        $original = Design::factory()->create();
        $original->product->update(['parts' => [['id' => 'new', 'label' => 'X', 'group' => 'alpha', 'x' => 0, 'y' => 0, 'w' => 1, 'h' => 1]]]);

        $this->actingAs($original->user)->post(route('designs.store'), [
            'name' => 'Salinan',
            'design' => $original->id,
            'selections' => ['r0-k0' => '#123456'],
        ])->assertSessionHasNoErrors();

        $copy = Design::latest('id')->first();
        $this->assertSame($original->parts, $copy->parts);
        $this->assertSame($original->product_id, $copy->product_id);
    }

    public function test_a_design_of_another_user_cannot_be_copied(): void
    {
        $otherDesign = Design::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('designs.store'), [
                'name' => 'Curian',
                'design' => $otherDesign->id,
                'selections' => ['r0-k0' => '#123456'],
            ])
            ->assertSessionHasErrors('design');

        $this->assertDatabaseCount('designs', 1);
    }

    public function test_owner_opens_a_design_in_the_editor_with_its_saved_layout(): void
    {
        $design = Design::factory()->create();
        $design->product->update(['parts' => []]);

        $this->actingAs($design->user)
            ->get(route('designs.show', $design))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Editor')
                ->where('product.parts', $design->parts)
                ->where('design.id', $design->id)
                ->where('design.selections', $design->selections)
            );
    }

    public function test_owner_updates_a_design(): void
    {
        $design = Design::factory()->create();

        $this->actingAs($design->user)
            ->put(route('designs.update', $design), [
                'name' => 'Nama baru',
                'selections' => ['r0-k1' => '#abcdef'],
            ])
            ->assertSessionHasNoErrors();

        $design->refresh();
        $this->assertSame('Nama baru', $design->name);
        $this->assertSame(['r0-k1' => '#abcdef'], $design->selections);
    }

    public function test_owner_deletes_a_design(): void
    {
        $design = Design::factory()->create();

        $this->actingAs($design->user)->delete(route('designs.destroy', $design));

        $this->assertModelMissing($design);
    }

    public function test_other_users_cannot_open_change_or_delete_a_design(): void
    {
        $design = Design::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->get(route('designs.show', $design))->assertForbidden();
        $this->put(route('designs.update', $design), ['name' => 'Diubah', 'selections' => ['r0-k0' => '#000000']])->assertForbidden();
        $this->delete(route('designs.destroy', $design))->assertForbidden();

        $this->assertModelExists($design);
        $this->assertNotSame('Diubah', $design->refresh()->name);
    }

    public function test_dashboard_lists_only_the_users_own_designs(): void
    {
        $design = Design::factory()->create();
        Design::factory()->create();

        $this->actingAs($design->user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('designs', 1)
                ->where('designs.0.id', $design->id)
            );
    }

    public function test_guest_who_logs_in_to_save_returns_to_the_editor(): void
    {
        $product = Product::factory()->create();
        $user = User::factory()->create();

        $this->get(route('editor.login', $product->slug))->assertRedirect(route('login'));

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('editor.login', $product->slug));
    }
}
