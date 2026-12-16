<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProductCanvas from '@/components/ProductCanvas.vue';
import type { Part } from '@/types';

const props = defineProps<{ parts: Part[] }>();

const groupColors: Record<string, string> = {
    alpha: '#f8fafc',
    modifier: '#cbd5e1',
    accent: '#fdba74',
};

const colors = computed(() =>
    Object.fromEntries(
        props.parts.map((part) => [part.id, groupColors[part.group]]),
    ),
);
</script>

<template>
    <Head title="Editor" />

    <main class="mx-auto max-w-5xl p-6">
        <ProductCanvas :parts="parts" :colors="colors" />
    </main>
</template>
