export interface Part {
    id: string;
    label: string;
    group: string;
    x: number;
    y: number;
    w: number;
    h: number;
}

export interface Product {
    name: string;
    slug: string;
    parts: Part[];
    options: {
        // Grup beserta warna bawaannya, berurutan sesuai tampilan.
        groups: { name: string; color: string }[];
    };
}
