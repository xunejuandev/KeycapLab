<?php

namespace Tests\Feature;

use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_open_the_editor_with_a_case_and_all_61_keys(): void
    {
        $this->seed(ProductSeeder::class);

        $response = $this->get(route('editor'));

        $response->assertOk();

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Editor')
            ->has('parts', 62)
            ->has('parts.0', fn (Assert $part) => $part
                ->where('id', 'case')
                ->where('label', '')
                ->where('group', 'case')
                ->where('x', -0.5)
                ->where('y', -0.5)
                ->where('w', 16)
                ->where('h', 6)
            )
            ->has('parts.1', fn (Assert $part) => $part
                ->where('id', 'r0-k0')
                ->where('label', 'Esc')
                ->where('group', 'accent')
                ->where('x', 0)
                ->where('y', 0)
                ->where('w', 1)
                ->where('h', 1)
            )
            ->where('groups', [
                ['name' => 'alpha', 'color' => '#f8fafc'],
                ['name' => 'modifier', 'color' => '#cbd5e1'],
                ['name' => 'accent', 'color' => '#fdba74'],
                ['name' => 'case', 'color' => '#334155'],
            ])
        );
    }

    public function test_every_row_is_15_units_wide(): void
    {
        $this->seed(ProductSeeder::class);

        $parts = $this->get(route('editor'))->inertiaProps('parts');

        $rowWidths = collect($parts)
            ->reject(fn ($part) => $part['group'] === 'case')
            ->groupBy('y')
            ->map(fn ($row) => $row->max(fn ($part) => $part['x'] + $part['w']))
            ->all();

        $this->assertEquals([15, 15, 15, 15, 15], $rowWidths);
    }

    public function test_returns_404_when_the_keyboard_has_not_been_seeded(): void
    {
        $response = $this->get(route('editor'));

        $response->assertNotFound();
    }
}
