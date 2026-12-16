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

const groups = Object.keys(groupColors);

// Warna pilihan pengguna, per id tombol. Contoh: { 'r0-k0': '#ef4444' }
const selections = ref<Record<string, string>>({});

// Id tombol yang sedang dipilih, atau null jika belum ada.
const selectedId = ref<string | null>(null);

// Nama grup yang akan diwarnai sekaligus.
const selectedGroup = ref('alpha');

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

function paintGroup(event: Event) {
    const color = (event.target as HTMLInputElement).value;

    props.parts
        .filter((part) => part.group === selectedGroup.value)
        .forEach((part) => {
            selections.value[part.id] = color;
        });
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

        <div class="flex items-center gap-3">
            <label for="group" class="text-sm">Warna grup</label>
            <select
                id="group"
                v-model="selectedGroup"
                class="rounded border bg-transparent px-2 py-1 text-sm"
            >
                <option v-for="group in groups" :key="group" :value="group">
                    {{ group }}
                </option>
            </select>
            <input
                type="color"
                aria-label="Warna grup"
                :value="groupColors[selectedGroup]"
                class="h-9 w-14 cursor-pointer"
                @input="paintGroup"
            />
            <button
                type="button"
                class="rounded border px-3 py-1 text-sm"
                @click="selections = {}"
            >
                Reset
            </button>
        </div>

        <ProductCanvas
            :parts="parts"
            :colors="colors"
            :selected-id="selectedId"
            @select="selectedId = $event"
        />
    </main>
</template>
