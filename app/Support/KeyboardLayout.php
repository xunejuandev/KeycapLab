<?php

namespace App\Support;

use InvalidArgumentException;

class KeyboardLayout
{
    /**
     * Build the parts of a keyboard from a compact list of rows.
     *
     * A key is either a label, which is 1u wide, or a [label, width] pair.
     * A null label leaves an empty gap of that width. A number in place of a
     * row leaves a vertical gap of that height. Positions and sizes are in key
     * units (u). The case comes first so it is drawn behind the keys, and it
     * extends past the keys by the padding.
     *
     * @param  list<float|int|list<string|array{0: string|null, 1: float|int}>>  $rows
     * @param  array<string, list<string>>  $groupLabels  Labels per group; any other label is "alpha".
     * @return list<array{id: string, label: string, group: string, x: float|int, y: float|int, w: float|int, h: float|int}>
     *
     * @throws InvalidArgumentException When the rows do not all have the same width.
     */
    public static function fromRows(array $rows, array $groupLabels = [], float $casePadding = 0.5): array
    {
        $keys = [];
        $width = null;
        $y = 0;
        $rowIndex = 0;

        foreach ($rows as $row) {
            if (! is_array($row)) {
                $y += $row;

                continue;
            }

            $x = 0;
            $keyIndex = 0;

            foreach ($row as $key) {
                [$label, $w] = is_array($key) ? $key : [$key, 1];

                if ($label !== null) {
                    $keys[] = [
                        'id' => "r{$rowIndex}-k{$keyIndex}",
                        'label' => $label,
                        'group' => self::groupFor($label, $groupLabels),
                        'x' => $x,
                        'y' => $y,
                        'w' => $w,
                        'h' => 1,
                    ];

                    $keyIndex++;
                }

                $x += $w;
            }

            $width ??= $x;

            if ((float) $x !== (float) $width) {
                throw new InvalidArgumentException("Row {$rowIndex} is {$x}u wide, expected {$width}u.");
            }

            $y++;
            $rowIndex++;
        }

        $case = [
            'id' => 'case',
            'label' => '',
            'group' => 'case',
            'x' => -$casePadding,
            'y' => -$casePadding,
            'w' => ($width ?? 0) + 2 * $casePadding,
            'h' => $y + 2 * $casePadding,
        ];

        return [$case, ...$keys];
    }

    /**
     * Find the group a key label belongs to.
     *
     * @param  array<string, list<string>>  $groupLabels
     */
    private static function groupFor(string $label, array $groupLabels): string
    {
        foreach ($groupLabels as $group => $labels) {
            if (in_array($label, $labels, true)) {
                return $group;
            }
        }

        return 'alpha';
    }
}
