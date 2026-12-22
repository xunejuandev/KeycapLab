import type { Part } from '@/types';

export interface Point {
    x: number;
    y: number;
}

// Matriks perspektif 3x3 dalam 8 angka (angka ke-9 selalu 1).
export type Homography = number[];

// Hitung matriks yang memetakan 4 titik `from` ke 4 titik `to`.
// Dipakai untuk mengubah koordinat layout (u) menjadi piksel foto,
// termasuk efek miring karena foto tidak diambil tegak lurus.
export function homography(from: Point[], to: Point[]): Homography {
    const rows: number[][] = [];

    from.forEach(({ x, y }, index) => {
        const { x: u, y: v } = to[index];

        rows.push([x, y, 1, 0, 0, 0, -u * x, -u * y, u]);
        rows.push([0, 0, 0, x, y, 1, -v * x, -v * y, v]);
    });

    return solve(rows);
}

export function project(matrix: Homography, { x, y }: Point): Point {
    const [a, b, c, d, e, f, g, h] = matrix;
    const w = g * x + h * y + 1;

    return { x: (a * x + b * y + c) / w, y: (d * x + e * y + f) / w };
}

// Eliminasi Gauss untuk sistem 8 persamaan (kolom terakhir = hasil).
function solve(rows: number[][]): number[] {
    const size = rows.length;

    for (let column = 0; column < size; column++) {
        let pivot = column;

        for (let row = column + 1; row < size; row++) {
            if (Math.abs(rows[row][column]) > Math.abs(rows[pivot][column])) {
                pivot = row;
            }
        }

        [rows[column], rows[pivot]] = [rows[pivot], rows[column]];

        for (let row = 0; row < size; row++) {
            if (row === column) {
                continue;
            }

            const factor = rows[row][column] / rows[column][column];

            for (let k = column; k <= size; k++) {
                rows[row][k] -= factor * rows[column][k];
            }
        }
    }

    return rows.map((row, index) => row[size] / row[index]);
}

// Sudut sebuah part (kiri atas, kanan atas, kanan bawah, kiri bawah), dalam u.
export function partCorners(part: Part): Point[] {
    return [
        { x: part.x, y: part.y },
        { x: part.x + part.w, y: part.y },
        { x: part.x + part.w, y: part.y + part.h },
        { x: part.x, y: part.y + part.h },
    ];
}

// Titik patokan: 4 sudut terluar area tombol. Tiap sudut memakai sudut tombol
// yang paling dekat dengannya, karena di sudut itu bisa saja tidak ada tombol
// (misalnya layar di kanan atas). Urut kiri atas, kanan atas, kanan bawah, kiri bawah.
// Patokan memakai tombol, bukan case, karena tebal bingkai case berbeda-beda.
export function anchors(parts: Part[]): { label: string; point: Point }[] {
    const keys = parts.filter((part) => part.group !== 'case');

    return keyBoxCorners(keys, 0).map((target, corner) => {
        const nearest = keys
            .map((part) => ({ part, point: partCorners(part)[corner] }))
            .reduce((best, candidate) =>
                distance(candidate.point, target) < distance(best.point, target)
                    ? candidate
                    : best,
            );

        return { label: nearest.part.label, point: nearest.point };
    });
}

// Sudut kotak yang membungkus semua tombol, diperbesar `margin` u ke luar.
function keyBoxCorners(keys: Part[], margin: number): Point[] {
    const left = Math.min(...keys.map((key) => key.x)) - margin;
    const top = Math.min(...keys.map((key) => key.y)) - margin;
    const right = Math.max(...keys.map((key) => key.x + key.w)) + margin;
    const bottom = Math.max(...keys.map((key) => key.y + key.h)) + margin;

    return [
        { x: left, y: top },
        { x: right, y: top },
        { x: right, y: bottom },
        { x: left, y: bottom },
    ];
}

function distance(a: Point, b: Point): number {
    return Math.hypot(a.x - b.x, a.y - b.y);
}

// Matriks dari layout (u) ke piksel foto, dari 4 titik yang diketuk pengguna.
export function photoMatrix(parts: Part[], corners: Point[]): Homography {
    return homography(
        anchors(parts).map((anchor) => anchor.point),
        corners,
    );
}

// Jarak titik contoh warna case dari tepi luar tombol, dalam u.
// Bingkai case paling tipis sekitar 0,25u, jadi 0,15u masih di atas case.
const CASE_OFFSET = 0.15;

// Titik-titik contoh warna sebuah part, dalam u.
// Tombol: grid di bagian tengah, menjauhi tepi yang miring dan bayangan.
// Case: cincin tepat di luar area tombol, karena ukuran case di foto
// tidak diketahui.
function samplePoints(part: Part, keys: Part[]): Point[] {
    const points: Point[] = [];

    if (part.group === 'case') {
        const box = keyBoxCorners(keys, CASE_OFFSET);

        // 20 titik di tiap sisi kotak, dari satu sudut ke sudut berikutnya.
        box.forEach((from, side) => {
            const to = box[(side + 1) % 4];

            for (let step = 0; step < 20; step++) {
                const t = step / 20;

                points.push({
                    x: from.x + (to.x - from.x) * t,
                    y: from.y + (to.y - from.y) * t,
                });
            }
        });

        return points;
    }

    for (let row = 0; row < 7; row++) {
        for (let column = 0; column < 7; column++) {
            points.push({
                x: part.x + part.w * (0.25 + (0.5 * column) / 6),
                y: part.y + part.h * (0.25 + (0.5 * row) / 6),
            });
        }
    }

    return points;
}

// Ambil warna setiap part dari foto. `corners` adalah 4 titik patokan
// (lihat `anchors`) di foto, dalam piksel `image`.
// Hasilnya format yang sama dengan `selections` di editor.
export function sampleColors(
    parts: Part[],
    corners: Point[],
    image: ImageData,
): Record<string, string> {
    const matrix = photoMatrix(parts, corners);
    const keys = parts.filter((part) => part.group !== 'case');

    return Object.fromEntries(
        parts.map((part) => {
            const pixels = samplePoints(part, keys)
                .map((point) => project(matrix, point))
                .map((point) => readPixel(image, point))
                .filter((pixel) => pixel !== null);

            return [part.id, toHex(median(pixels))];
        }),
    );
}

function readPixel(image: ImageData, { x, y }: Point): number[] | null {
    const column = Math.round(x);
    const row = Math.round(y);

    if (column < 0 || row < 0 || column >= image.width || row >= image.height) {
        return null;
    }

    const offset = (row * image.width + column) * 4;

    return [image.data[offset], image.data[offset + 1], image.data[offset + 2]];
}

// Median per kanal warna, supaya legend tombol dan pantulan cahaya
// tidak ikut menggeser warna seperti pada rata-rata.
function median(pixels: number[][]): number[] {
    if (pixels.length === 0) {
        return [0, 0, 0];
    }

    return [0, 1, 2].map((channel) => {
        const values = pixels
            .map((pixel) => pixel[channel])
            .sort((a, b) => a - b);

        return values[Math.floor(values.length / 2)];
    });
}

function toHex(rgb: number[]): string {
    return (
        '#' + rgb.map((value) => value.toString(16).padStart(2, '0')).join('')
    );
}
