<script setup lang="ts">
import { computed } from 'vue';
import type { Part } from '@/types';

const props = defineProps<{
    parts: Part[];
    colors: Record<string, string>;
}>();

const UNIT = 60;
const GAP = 4;

const viewBox = computed(() => {
    const width = Math.max(...props.parts.map((part) => part.x + part.w));
    const height = Math.max(...props.parts.map((part) => part.y + part.h));

    return `0 0 ${width * UNIT} ${height * UNIT}`;
});
</script>

<template>
    <svg :viewBox="viewBox" class="w-full">
        <g v-for="part in parts" :key="part.id">
            <rect
                :x="part.x * UNIT + GAP / 2"
                :y="part.y * UNIT + GAP / 2"
                :width="part.w * UNIT - GAP"
                :height="part.h * UNIT - GAP"
                :fill="colors[part.id]"
                stroke="#64748b"
                rx="6"
            />
            <text
                :x="(part.x + part.w / 2) * UNIT"
                :y="(part.y + part.h / 2) * UNIT"
                text-anchor="middle"
                dominant-baseline="central"
                font-size="14"
                fill="#0f172a"
            >
                {{ part.label }}
            </text>
        </g>
    </svg>
</template>
