<?php

// Tombol 1u cukup ditulis labelnya. Selain itu: [label, lebar].
$rows = [
    ['Esc', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '-', '=', ['Backspace', 2]],
    [['Tab', 1.5], 'Q', 'W', 'E', 'R', 'T', 'Y', 'U', 'I', 'O', 'P', '[', ']', ['\\', 1.5]],
    [['Caps', 1.75], 'A', 'S', 'D', 'F', 'G', 'H', 'J', 'K', 'L', ';', "'", ['Enter', 2.25]],
    [['Shift', 2.25], 'Z', 'X', 'C', 'V', 'B', 'N', 'M', ',', '.', '/', ['Shift', 2.75]],
    [['Ctrl', 1.25], ['Win', 1.25], ['Alt', 1.25], ['Space', 6.25], ['Alt', 1.25], ['Fn', 1.25], ['Menu', 1.25], ['Ctrl', 1.25]],
];

$accents = ['Esc', 'Enter'];
$modifiers = ['Backspace', 'Tab', 'Caps', 'Shift', 'Ctrl', 'Win', 'Alt', 'Fn', 'Menu'];

$parts = [];

foreach ($rows as $y => $row) {
    $x = 0;

    foreach ($row as $index => $key) {
        [$label, $w] = is_array($key) ? $key : [$key, 1];

        $parts[] = [
            'id' => "r{$y}-k{$index}",
            'label' => $label,
            'group' => match (true) {
                in_array($label, $accents, true) => 'accent',
                in_array($label, $modifiers, true) => 'modifier',
                default => 'alpha',
            },
            'x' => $x,
            'y' => $y,
            'w' => $w,
            'h' => 1,
        ];

        $x += $w;
    }

    if ($x != 15) {
        exit("Baris {$y} lebarnya {$x}u, seharusnya 15u\n");
    }
}

file_put_contents(
    __DIR__.'/keyboard-60.json',
    json_encode($parts, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
);

echo count($parts)." tombol ditulis\n";