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
        groups: { name: string; label: string; color: string }[];
    };
}

// Skema warna jadi, sudah dihitung untuk layout yang sedang dibuka.
export interface Preset {
    name: string;
    slug: string;
    // Warna per id part; case tidak ada jika preset tidak mewarnainya.
    colors: Record<string, string>;
}

// Desain tersimpan yang sedang dibuka di editor.
export interface SavedDesign {
    id: number;
    name: string;
    // Warna setiap part, lengkap.
    selections: Record<string, string>;
    // Ada selama desain dibagikan lewat link.
    share_slug: string | null;
}

// Desain tersimpan di daftar "Desain saya".
export interface DesignSummary extends SavedDesign {
    parts: Part[];
    updated_at: string;
}
