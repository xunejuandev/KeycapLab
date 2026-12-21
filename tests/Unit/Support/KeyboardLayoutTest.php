<?php

namespace Tests\Unit\Support;

use App\Support\KeyboardLayout;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class KeyboardLayoutTest extends TestCase
{
    public function test_places_keys_left_to_right_using_their_widths(): void
    {
        $parts = KeyboardLayout::fromRows([
            ['Tab', ['Q', 1.5], 'W'],
            [['Shift', 2.5], 'Z'],
        ]);

        $keys = array_slice($parts, 1);

        $this->assertSame(
            [
                ['r0-k0', 'Tab', 0, 0, 1],
                ['r0-k1', 'Q', 1, 0, 1.5],
                ['r0-k2', 'W', 2.5, 0, 1],
                ['r1-k0', 'Shift', 0, 1, 2.5],
                ['r1-k1', 'Z', 2.5, 1, 1],
            ],
            array_map(fn (array $key): array => [$key['id'], $key['label'], $key['x'], $key['y'], $key['w']], $keys),
        );
    }

    public function test_adds_a_case_first_that_surrounds_every_key(): void
    {
        $parts = KeyboardLayout::fromRows([['A', 'B'], ['C', 'D']], casePadding: 0.5);

        $this->assertSame(
            ['id' => 'case', 'label' => '', 'group' => 'case', 'x' => -0.5, 'y' => -0.5, 'w' => 3.0, 'h' => 3.0],
            $parts[0],
        );
    }

    public function test_assigns_groups_by_label_and_falls_back_to_alpha(): void
    {
        $parts = KeyboardLayout::fromRows(
            [['Esc', 'A', ['Shift', 2]]],
            ['accent' => ['Esc'], 'modifier' => ['Shift']],
        );

        $this->assertSame(['case', 'accent', 'alpha', 'modifier'], array_column($parts, 'group'));
    }

    public function test_leaves_gaps_between_keys_and_rows_without_creating_parts(): void
    {
        $parts = KeyboardLayout::fromRows([
            ['A', [null, 0.5], 'B'],
            0.5,
            [[null, 1], ['C', 1.5]],
        ]);

        $this->assertSame(
            [
                ['case', -0.5, -0.5, 3.5, 3.5],
                ['r0-k0', 0, 0, 1, 1],
                ['r0-k1', 1.5, 0, 1, 1],
                ['r1-k0', 1, 1.5, 1.5, 1],
            ],
            array_map(fn (array $part): array => [$part['id'], $part['x'], $part['y'], $part['w'], $part['h']], $parts),
        );
    }

    public function test_rejects_rows_with_different_widths(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Row 1 is 2.75u wide, expected 3u.');

        KeyboardLayout::fromRows([['A', 'B', 'C'], ['A', ['B', 1.75]]]);
    }
}
