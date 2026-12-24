<script setup lang="ts">
import { computed } from 'vue';
import { inkOn } from '@/lib/colors';
import type { Part } from '@/types';

const props = defineProps<{
    parts: Part[];
    colors: Record<string, string>;
    selectedId?: string | null;
    // Hanya menampilkan gambar, tanpa part yang bisa diklik.
    readonly?: boolean;
    // Warna baru menyapu dari kiri ke kanan, misalnya saat preset dipakai.
    sweep?: boolean;
}>();

const emit = defineEmits<{
    select: [id: string];
}>();

const UNIT = 60;

// Bentuk tombol dalam satuan UNIT: celah antar tombol, lalu jarak sisi atas
// tombol (tempat huruf) dari tepi badannya.
const GAP = 0.04;
const FACE = { x: 0.09, top: 0.05, bottom: 0.16 };

// Tebal bibir bawah part dasar, misalnya case.
const LIP = 0.2;

// Lebar satu unit di layar saat bisa diklik. 44px adalah ukuran sentuh
// minimum; di layar sempit gambar digulir ke samping, bukan dikecilkan.
const MIN_UNIT_PX = 44;
const MAX_UNIT_PX = 66;

// Part boleh berada di koordinat negatif, misalnya case yang lebih lebar
// dari tombol, jadi batas kiri dan atas juga dihitung dari data.
const bounds = computed(() => {
    const x = Math.min(...props.parts.map((part) => part.x));
    const y = Math.min(...props.parts.map((part) => part.y));
    const right = Math.max(...props.parts.map((part) => part.x + part.w));
    const bottom = Math.max(...props.parts.map((part) => part.y + part.h));

    return { x, y, w: right - x, h: bottom - y + LIP };
});

const viewBox = computed(() =>
    [bounds.value.x, bounds.value.y, bounds.value.w, bounds.value.h]
        .map((value) => value * UNIT)
        .join(' '),
);

const size = computed(() =>
    props.readonly
        ? undefined
        : {
              minWidth: `${bounds.value.w * MIN_UNIT_PX}px`,
              maxWidth: `${bounds.value.w * MAX_UNIT_PX}px`,
          },
);

const selectedPart = computed(() =>
    props.parts.find((part) => part.id === props.selectedId),
);

// Atribut kotak: posisi part ditambah jarak ke dalam (atau ke luar jika minus).
function box(part: Part, left: number, top = left, bottom = top) {
    return {
        x: (part.x + left) * UNIT,
        y: (part.y + top) * UNIT,
        width: (part.w - left * 2) * UNIT,
        height: (part.h - top - bottom) * UNIT,
    };
}

function shade(color: string, percent: number) {
    return `color-mix(in srgb, ${color} ${percent}%, #000)`;
}

// Label panjang di tombol 1u, misalnya Pause, perlu huruf lebih kecil.
function fontSize(part: Part) {
    if (part.label.length === 1) {
        return 0.3 * UNIT;
    }

    return (part.label.length > 4 && part.w <= 1 ? 0.2 : 0.22) * UNIT;
}

function buttonAttributes(part: Part) {
    if (props.readonly) {
        return {};
    }

    return {
        role: 'button',
        tabindex: 0,
        'aria-label': part.label || part.id,
        'aria-pressed': part.id === props.selectedId,
        class: 'part cursor-pointer touch-manipulation',
    };
}
</script>

<template>
    <svg
        :viewBox="viewBox"
        :style="size"
        :class="['mx-auto block w-full', { sweep }]"
    >
        <g
            v-for="part in parts"
            :key="part.id"
            v-bind="buttonAttributes(part)"
            :style="{ '--delay': `${Math.max(0, part.x) * 16}ms` }"
            @click="emit('select', part.id)"
            @keydown.enter="emit('select', part.id)"
            @keydown.space.prevent="emit('select', part.id)"
        >
            <template v-if="part.label">
                <!-- Area sentuh penuh, supaya celah antar tombol tidak mengenai case. -->
                <rect v-bind="box(part, 0)" fill="transparent" />
                <rect
                    v-bind="box(part, GAP)"
                    :rx="0.12 * UNIT"
                    :style="{ fill: shade(colors[part.id], 78) }"
                />
                <rect
                    v-bind="
                        box(
                            part,
                            GAP + FACE.x,
                            GAP + FACE.top,
                            GAP + FACE.bottom,
                        )
                    "
                    :rx="0.1 * UNIT"
                    :style="{ fill: colors[part.id] }"
                />
                <text
                    :x="(part.x + GAP + FACE.x + 0.1) * UNIT"
                    :y="
                        (part.y + GAP + FACE.top + 0.1) * UNIT +
                        fontSize(part) * 0.78
                    "
                    :font-size="fontSize(part)"
                    font-weight="500"
                    :style="{ fill: inkOn(colors[part.id]) }"
                    class="pointer-events-none select-none"
                >
                    {{ part.label }}
                </text>
            </template>
            <!-- Part tanpa label adalah dasar, misalnya case. -->
            <template v-else>
                <rect
                    v-bind="box(part, 0, LIP, -LIP)"
                    :rx="0.22 * UNIT"
                    :style="{ fill: shade(colors[part.id], 62) }"
                />
                <rect
                    v-bind="box(part, 0)"
                    :rx="0.22 * UNIT"
                    :style="{ fill: colors[part.id] }"
                />
            </template>
        </g>
        <!-- Dua garis, putih dan gelap, supaya terlihat di warna apa pun. -->
        <g
            v-if="selectedPart"
            fill="none"
            stroke-width="3"
            class="pointer-events-none"
        >
            <rect
                v-bind="box(selectedPart, selectedPart.label ? 0.015 : 0.05)"
                :rx="0.14 * UNIT"
                stroke="#ffffff"
            />
            <rect
                v-bind="box(selectedPart, selectedPart.label ? -0.035 : 0.1)"
                :rx="0.18 * UNIT"
                stroke="#20123a"
            />
        </g>
    </svg>
</template>

<style scoped>
.part:focus-visible {
    outline: 3px solid #ffffff;
    outline-offset: 1px;
    filter: drop-shadow(0 0 2px #20123a);
}

@media (prefers-reduced-motion: no-preference) {
    .sweep :is(rect, text) {
        transition: fill 220ms ease var(--delay);
    }
}
</style>
