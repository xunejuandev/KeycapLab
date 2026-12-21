import type { Product } from '@/types';

// Warna bawaan setiap part, diambil dari grupnya: { 'r0-k0': '#fdba74', ... }
export function defaultColors(product: Product): Record<string, string> {
    const groupColors = Object.fromEntries(
        product.options.groups.map((group) => [group.name, group.color]),
    );

    return Object.fromEntries(
        product.parts.map((part) => [part.id, groupColors[part.group]]),
    );
}
