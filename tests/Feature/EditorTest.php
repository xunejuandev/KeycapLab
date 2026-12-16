<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EditorTest extends TestCase
{
    public function test_guests_can_open_the_editor_with_all_61_keys(): void
    {
        $response = $this->get(route('editor'));

        $response->assertOk();

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Keyboard60')
            ->has('parts', 61)
            ->has('parts.0', fn (Assert $part) => $part
                ->where('id', 'r0-k0')
                ->where('label', 'Esc')
                ->where('group', 'accent')
                ->where('x', 0)
                ->where('y', 0)
                ->where('w', 1)
                ->where('h', 1)
            )
        );
    }

    public function test_every_row_is_15_units_wide(): void
    {
        $parts = $this->get(route('editor'))->inertiaProps('parts');

        $rowWidths = collect($parts)
            ->groupBy('y')
            ->map(fn ($row) => $row->max(fn ($part) => $part['x'] + $part['w']))
            ->all();

        $this->assertEquals([15, 15, 15, 15, 15], $rowWidths);
    }
}
