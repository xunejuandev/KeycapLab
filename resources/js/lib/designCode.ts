import type { Product } from '@/types';

// Kode desain: nama layout, titik dua, lalu warna setiap part tanpa `#`,
// berurutan seperti di layout. Contoh: "keyboard-60:334155f8fafcfdba74..."
// Tidak disimpan di server, jadi tamu pun bisa membagikan desainnya.
export function createDesignCode(
    product: Product,
    colors: Record<string, string>,
): string {
    const hex = product.parts
        .map((part) => (colors[part.id] ?? '#000000').slice(1))
        .join('');

    return `${product.slug}:${hex}`;
}

// Baca kode menjadi warna per id part. Melempar Error berisi pesan untuk
// pengguna jika kode bukan untuk layout ini atau isinya tidak valid.
export function readDesignCode(
    product: Product,
    code: string,
): Record<string, string> {
    const [slug, hex = ''] = code.trim().split(':');

    if (slug !== product.slug) {
        throw new Error(
            `Kode ini untuk layout "${slug}", bukan ${product.name}.`,
        );
    }

    // ponytail: hanya jumlah part yang dicek; layout yang berubah dengan
    // jumlah tombol sama tidak terdeteksi. Tambah checksum id jika perlu.
    if (!/^[0-9a-f]*$/i.test(hex) || hex.length !== product.parts.length * 6) {
        throw new Error('Kode rusak, atau layout-nya sudah berubah.');
    }

    return Object.fromEntries(
        product.parts.map((part, index) => [
            part.id,
            `#${hex.slice(index * 6, index * 6 + 6).toLowerCase()}`,
        ]),
    );
}
