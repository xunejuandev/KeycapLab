<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ProductCanvas from '@/components/ProductCanvas.vue';
import type { Part } from '@/types';

const props = defineProps<{ parts: Part[] }>();

const groupColors: Record<string, string> = {
    alpha: '#f8fafc',
    modifier: '#cbd5e1',
    accent: '#fdba74',
};

// Warna pilihan pengguna, per id tombol. Contoh: { 'r0-k0': '#ef4444' }
const selections = ref<Record<string, string>>({});

// Id tombol yang sedang dipilih, atau null jika belum ada.
const selectedId = ref<string | null>(null);

const colors = computed(() =>
    Object.fromEntries(
        props.parts.map((part) => [
            part.id,
            selections.value[part.id] ?? groupColors[part.group],
        ]),
    ),
);

const selectedPart = computed(() =>
    props.parts.find((part) => part.id === selectedId.value),
);

function paintSelected(event: Event) {
    if (!selectedId.value) {
        return;
    }

    const color = (event.target as HTMLInputElement).value;

    selections.value[selectedId.value] = color;
}
</script>

<template>
    <Head title="Editor" />

    <main class="mx-auto max-w-5xl space-y-4 p-6">
        <div class="flex items-center gap-3">
            <label for="key-color" class="text-sm">
                {{
                    selectedPart
                        ? `Warna tombol ${selectedPart.label}`
                        : 'Klik satu tombol untuk memilih'
                }}
            </label>
            <input
                id="key-color"
                type="color"
                :disabled="!selectedPart"
                :value="selectedPart ? colors[selectedPart.id] : '#000000'"
                class="h-9 w-14 cursor-pointer disabled:cursor-not-allowed disabled:opacity-40"
                @input="paintSelected"
            />
        </div>

        <ProductCanvas
            :parts="parts"
            :colors="colors"
            :selected-id="selectedId"
            @select="selectedId = $event"
        />
    </main>
</template>
