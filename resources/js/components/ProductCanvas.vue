<script setup lang="ts">
import { computed } from 'vue';
import type { Part } from '@/types';

const props = defineProps<{
    parts: Part[];
    colors: Record<string, string>;
    selectedId?: string | null;
    // Hanya menampilkan gambar, tanpa part yang bisa diklik.
    readonly?: boolean;
}>();

const emit = defineEmits<{
    select: [id: string];
}>();

const UNIT = 60;
const GAP = 4;

// Part boleh berada di koordinat negatif, misalnya case yang lebih lebar
// dari tombol, jadi batas kiri dan atas juga dihitung dari data.
const viewBox = computed(() => {
    const left = Math.min(...props.parts.map((part) => part.x));
    const top = Math.min(...props.parts.map((part) => part.y));
    const right = Math.max(...props.parts.map((part) => part.x + part.w));
    const bottom = Math.max(...props.parts.map((part) => part.y + part.h));

    return [left, top, right - left, bottom - top]
        .map((value) => value * UNIT)
        .join(' ');
});

function buttonAttributes(part: Part) {
    if (props.readonly) {
        return {};
    }

    return {
        role: 'button',
        tabindex: 0,
        'aria-label': part.label || part.id,
        'aria-pressed': part.id === props.selectedId,
        class: 'cursor-pointer',
    };
}
</script>

<template>
    <svg :viewBox="viewBox" class="w-full">
        <g
            v-for="part in parts"
            :key="part.id"
            v-bind="buttonAttributes(part)"
            @click="emit('select', part.id)"
            @keydown.enter="emit('select', part.id)"
            @keydown.space.prevent="emit('select', part.id)"
        >
            <rect
                :x="part.x * UNIT + GAP / 2"
                :y="part.y * UNIT + GAP / 2"
                :width="part.w * UNIT - GAP"
                :height="part.h * UNIT - GAP"
                :fill="colors[part.id]"
                :stroke="part.id === selectedId ? '#2563eb' : '#64748b'"
                :stroke-width="part.id === selectedId ? 4 : 1"
                rx="6"
            />
            <text
                v-if="part.label"
                :x="(part.x + part.w / 2) * UNIT"
                :y="(part.y + part.h / 2) * UNIT"
                text-anchor="middle"
                dominant-baseline="central"
                font-size="14"
                fill="#0f172a"
                class="pointer-events-none select-none"
            >
                {{ part.label }}
            </text>
        </g>
    </svg>
</template>
