<?php

namespace Tests\Feature;

use App\Models\Preset;
use App\Models\Product;
use Database\Seeders\PresetSeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_choose_from_every_layout(): void
    {
        $this->seed(ProductSeeder::class);

        $response = $this->get(route('editor.index'));

        $response->assertOk();

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Layouts')
            ->where('products.0.slug', 'keyboard-60')
            ->where('products.1.slug', 'keyboard-65')
            ->where('products.2.slug', 'keyboard-75')
            ->where('products.3.slug', 'keyboard-tkl')
            ->has('products', 4)
        );
    }

    public function test_guests_can_open_the_editor_with_a_case_and_all_61_keys(): void
    {
        $this->seed(ProductSeeder::class);

        $response = $this->get(route('editor.show', 'keyboard-60'));

        $response->assertOk();

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Editor')
            ->where('product.name', 'Keyboard 60%')
            ->has('product.parts', 62)
            ->has('product.parts.0', fn (Assert $part) => $part
                ->where('id', 'case')
                ->where('label', '')
                ->where('group', 'case')
                ->where('x', -0.5)
                ->where('y', -0.5)
                ->where('w', 16)
                ->where('h', 6)
            )
            ->has('product.parts.1', fn (Assert $part) => $part
                ->where('id', 'r0-k0')
                ->where('label', 'Esc')
                ->where('group', 'accent')
                ->where('x', 0)
                ->where('y', 0)
                ->where('w', 1)
                ->where('h', 1)
            )
            ->where('product.options.groups', [
                ['name' => 'alpha', 'label' => 'Huruf', 'color' => '#f8fafc'],
                ['name' => 'modifier', 'label' => 'Modifier', 'color' => '#cbd5e1'],
                ['name' => 'accent', 'label' => 'Aksen', 'color' => '#fdba74'],
                ['name' => 'case', 'label' => 'Case', 'color' => '#334155'],
            ])
        );
    }

    /**
     * @return array<string, array{string, int, float, float}>
     */
    public static function layouts(): array
    {
        return [
            '60%' => ['keyboard-60', 61, 16.0, 6.0],
            '65%' => ['keyboard-65', 68, 17.0, 6.0],
            '75%' => ['keyboard-75', 82, 17.0, 7.25],
            'TKL' => ['keyboard-tkl', 87, 19.25, 7.5],
        ];
    }

    #[DataProvider('layouts')]
    public function test_layout_has_the_key_count_and_case_size_of_the_real_keyboard(string $slug, int $keyCount, float $caseWidth, float $caseHeight): void
    {
        $this->seed(ProductSeeder::class);

        $parts = $this->get(route('editor.show', $slug))->inertiaProps('product.parts');

        $this->assertCount($keyCount + 1, $parts);
        $this->assertCount($keyCount + 1, array_unique(array_column($parts, 'id')));
        $this->assertSame($caseWidth, (float) $parts[0]['w']);
        $this->assertSame($caseHeight, (float) $parts[0]['h']);
    }

    public function test_every_row_is_15_units_wide(): void
    {
        $this->seed(ProductSeeder::class);

        $parts = $this->get(route('editor.show', 'keyboard-60'))->inertiaProps('product.parts');

        $rowWidths = collect($parts)
            ->reject(fn ($part) => $part['group'] === 'case')
            ->groupBy('y')
            ->map(fn ($row) => $row->max(fn ($part) => $part['x'] + $part['w']))
            ->all();

        $this->assertEquals([15, 15, 15, 15, 15], $rowWidths);
    }

    public function test_preset_colors_keys_by_group_and_lets_a_key_color_win(): void
    {
        $product = Product::factory()->create();
        Preset::factory()->create([
            'colors' => [
                'groups' => ['alpha' => '#111111', 'accent' => '#222222'],
                'keys' => ['Enter' => '#333333'],
            ],
        ]);

        $colors = $this->get(route('editor.show', $product->slug))->inertiaProps('presets.0.colors');

        $this->assertSame(['r0-k0' => '#222222', 'r0-k1' => '#111111', 'r0-k2' => '#333333'], $colors);
    }

    public function test_preset_colors_the_case_only_when_it_has_a_case_color(): void
    {
        $product = Product::factory()->create();
        Preset::factory()->create(['colors' => ['groups' => ['alpha' => '#111111']]]);
        Preset::factory()->create(['colors' => ['groups' => ['alpha' => '#111111', 'case' => '#444444']]]);

        $presets = $this->get(route('editor.show', $product->slug))->inertiaProps('presets');

        $this->assertArrayNotHasKey('case', $presets[0]['colors']);
        $this->assertSame('#444444', $presets[1]['colors']['case']);
    }

    public function test_every_seeded_preset_colors_every_key_of_every_layout(): void
    {
        $this->seed([ProductSeeder::class, PresetSeeder::class]);

        foreach (Product::all() as $product) {
            $presets = $this->get(route('editor.show', $product->slug))->inertiaProps('presets');
            $keyCount = count($product->parts) - 1;

            $this->assertCount(8, $presets);

            foreach ($presets as $preset) {
                $keyColors = array_diff_key($preset['colors'], ['case' => true]);

                $this->assertCount($keyCount, $keyColors, "Preset {$preset['slug']} misses keys on {$product->slug}.");
            }
        }
    }

    public function test_returns_404_when_the_layout_does_not_exist(): void
    {
        Product::factory()->create(['slug' => 'keyboard-60']);

        $response = $this->get(route('editor.show', 'keyboard-99'));

        $response->assertNotFound();
    }
}
