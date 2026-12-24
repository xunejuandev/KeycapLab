<script setup lang="ts">
import { computed, ref, shallowRef, useTemplateRef } from 'vue';
import ProductCanvas from '@/components/ProductCanvas.vue';
import {
    anchors,
    partCorners,
    photoMatrix,
    project,
    sampleColors,
} from '@/lib/scan';
import type { Point } from '@/lib/scan';
import type { Product } from '@/types';

const props = defineProps<{ product: Product }>();

const emit = defineEmits<{
    apply: [colors: Record<string, string>];
    cancel: [];
}>();

// Foto diperkecil agar ringan di HP; cukup untuk mengambil warna.
const MAX_SIZE = 1024;

const CORNER_NAMES = ['kiri atas', 'kanan atas', 'kanan bawah', 'kiri bawah'];

const canvas = useTemplateRef('canvas');
const photo = shallowRef<ImageData | null>(null);
const corners = ref<Point[]>([]);
const draggedIndex = ref<number | null>(null);
const error = ref('');

// Tombol yang sudutnya diketuk, misalnya Esc, Del, →, Ctrl.
const anchorLabels = computed(() =>
    anchors(props.product.parts).map((anchor) => anchor.label),
);

const markerRadius = computed(
    () => Math.max(photo.value?.width ?? 0, photo.value?.height ?? 0) * 0.025,
);

const isComplete = computed(() => corners.value.length === 4);

// Garis tombol di atas foto, supaya pengguna bisa melihat sudutnya pas.
// Case tidak digambar karena ukurannya di foto tidak diketahui.
const outlines = computed(() => {
    if (!isComplete.value) {
        return [];
    }

    const matrix = photoMatrix(props.product.parts, corners.value);

    return props.product.parts
        .filter((part) => part.group !== 'case')
        .map((part) => ({
            id: part.id,
            points: partCorners(part)
                .map((point) => project(matrix, point))
                .map(({ x, y }) => `${x},${y}`)
                .join(' '),
        }));
});

const scannedColors = computed(() =>
    isComplete.value && photo.value
        ? sampleColors(props.product.parts, corners.value, photo.value)
        : null,
);

async function loadPhoto(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    input.value = '';

    if (!file) {
        return;
    }

    error.value = '';

    const url = URL.createObjectURL(file);
    const image = new Image();

    try {
        image.src = url;
        await image.decode();
    } catch {
        error.value = 'Foto tidak bisa dibuka. Coba foto JPG atau PNG.';

        return;
    } finally {
        URL.revokeObjectURL(url);
    }

    const scale = Math.min(
        1,
        MAX_SIZE / Math.max(image.naturalWidth, image.naturalHeight),
    );
    const element = canvas.value!;

    element.width = Math.round(image.naturalWidth * scale);
    element.height = Math.round(image.naturalHeight * scale);

    const context = element.getContext('2d', { willReadFrequently: true })!;

    context.drawImage(image, 0, 0, element.width, element.height);
    photo.value = context.getImageData(0, 0, element.width, element.height);
    corners.value = [];
}

// Posisi pointer dalam piksel foto.
function photoPoint(event: PointerEvent): Point {
    const box = (event.currentTarget as SVGSVGElement).getBoundingClientRect();

    return {
        x: ((event.clientX - box.left) / box.width) * photo.value!.width,
        y: ((event.clientY - box.top) / box.height) * photo.value!.height,
    };
}

function startDrag(event: PointerEvent) {
    const point = photoPoint(event);
    // Jangkauan sentuh 24px di layar, seukuran ujung jari, berapa pun ukuran foto.
    const box = (event.currentTarget as SVGSVGElement).getBoundingClientRect();
    const reach = (24 / box.width) * photo.value!.width;
    const nearest = corners.value.findIndex(
        (corner) => Math.hypot(corner.x - point.x, corner.y - point.y) < reach,
    );

    if (nearest !== -1) {
        draggedIndex.value = nearest;
    } else if (!isComplete.value) {
        corners.value.push(point);
        draggedIndex.value = corners.value.length - 1;
    } else {
        return;
    }

    (event.currentTarget as SVGSVGElement).setPointerCapture(event.pointerId);
}

function drag(event: PointerEvent) {
    if (draggedIndex.value !== null) {
        corners.value[draggedIndex.value] = photoPoint(event);
    }
}
</script>

<template>
    <section class="space-y-4 rounded-xl bg-background p-5">
        <div class="flex flex-wrap items-center gap-3">
            <label
                class="btn-keycap has-focus-visible:outline-2 has-focus-visible:outline-brand"
            >
                Ambil foto
                <input
                    type="file"
                    accept="image/*"
                    capture="environment"
                    class="sr-only"
                    @change="loadPhoto"
                />
            </label>
            <label
                class="btn-outline has-focus-visible:outline-2 has-focus-visible:outline-brand"
            >
                Pilih dari galeri
                <input
                    type="file"
                    accept="image/*"
                    class="sr-only"
                    @change="loadPhoto"
                />
            </label>
            <button
                type="button"
                class="ml-auto min-h-11 cursor-pointer text-muted-foreground underline underline-offset-3"
                @click="emit('cancel')"
            >
                Batal
            </button>
        </div>

        <p v-if="error" role="alert" class="text-red-700">{{ error }}</p>

        <p v-if="!photo" class="text-muted-foreground">
            Foto keyboard tegak lurus dari atas, semua tombol terlihat, cahaya
            merata.
        </p>

        <p v-else class="min-h-[2lh]">
            {{
                isComplete
                    ? 'Geser titik sampai garis pas dengan tombol di foto.'
                    : `Ketuk sudut ${CORNER_NAMES[corners.length]} tombol ${anchorLabels[corners.length]}.`
            }}
        </p>

        <div v-show="photo" class="relative inline-block max-w-full">
            <canvas ref="canvas" class="block max-h-[70vh] max-w-full" />
            <svg
                v-if="photo"
                :viewBox="`0 0 ${photo.width} ${photo.height}`"
                class="absolute inset-0 h-full w-full touch-none"
                @pointerdown="startDrag"
                @pointermove="drag"
                @pointerup="draggedIndex = null"
                @pointercancel="draggedIndex = null"
            >
                <polygon
                    v-for="outline in outlines"
                    :key="outline.id"
                    :points="outline.points"
                    fill="none"
                    stroke="#22d3ee"
                    :stroke-width="markerRadius / 5"
                />
                <g v-for="(corner, index) in corners" :key="index">
                    <circle
                        :cx="corner.x"
                        :cy="corner.y"
                        :r="markerRadius"
                        fill="#2563eb"
                        stroke="#ffffff"
                        :stroke-width="markerRadius / 4"
                    />
                    <text
                        :x="corner.x"
                        :y="corner.y"
                        text-anchor="middle"
                        dominant-baseline="central"
                        :font-size="markerRadius * 1.2"
                        fill="#ffffff"
                        class="pointer-events-none select-none"
                    >
                        {{ index + 1 }}
                    </text>
                </g>
            </svg>
        </div>

        <template v-if="scannedColors">
            <h2 class="text-[17px] font-bold">Hasil scan</h2>
            <ProductCanvas
                :parts="product.parts"
                :colors="scannedColors"
                readonly
            />
            <div class="flex gap-3">
                <button
                    type="button"
                    class="btn-keycap"
                    @click="emit('apply', scannedColors)"
                >
                    Pakai warna ini
                </button>
                <button type="button" class="btn-outline" @click="corners = []">
                    Ulang sudut
                </button>
            </div>
        </template>
    </section>
</template>
