import type { Part, Product } from '@/types';

// Warna bawaan setiap part, diambil dari grupnya: { 'r0-k0': '#fdba74', ... }
export function defaultColors(product: Product): Record<string, string> {
    const groupColors = Object.fromEntries(
        product.options.groups.map((group) => [group.name, group.color]),
    );

    return Object.fromEntries(
        product.parts.map((part) => [part.id, groupColors[part.group]]),
    );
}

// Warna yang paling banyak dipakai di satu grup. Jika seri, yang terakhir
// menang: pada grup aksen itu Enter, yang lebih menonjol daripada Esc.
export function groupColor(
    parts: Part[],
    colors: Record<string, string>,
    group: string,
): string | undefined {
    const counts = new Map<string, number>();
    let winner: string | undefined;

    for (const part of parts) {
        const color = part.group === group ? colors[part.id] : undefined;

        if (color) {
            counts.set(color, (counts.get(color) ?? 0) + 1);
        }
    }

    for (const [color, count] of counts) {
        if (!winner || count >= counts.get(winner)!) {
            winner = color;
        }
    }

    return winner;
}

// Terang relatif menurut WCAG, dari 0 (hitam) sampai 1 (putih).
function luminance(hex: string): number {
    const [red, green, blue] = [1, 3, 5].map((start) => {
        const value = parseInt(hex.slice(start, start + 2), 16) / 255;

        return value <= 0.03928
            ? value / 12.92
            : ((value + 0.055) / 1.055) ** 2.4;
    });

    return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
}

// Warna huruf yang terbaca di atas warna apa pun. Di batas 0.179 kontras
// hitam dan putih sama, jadi hasilnya selalu minimal 4,5:1.
export function inkOn(hex: string): '#000000' | '#ffffff' {
    return luminance(hex) > 0.179 ? '#000000' : '#ffffff';
}
