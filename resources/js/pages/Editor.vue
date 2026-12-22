<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { useEventListener } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
import PhotoScan from '@/components/PhotoScan.vue';
import ProductCanvas from '@/components/ProductCanvas.vue';
import { defaultColors } from '@/lib/colors';
import { index } from '@/routes/editor';
import { useDesignStore } from '@/stores/design';
import type { Preset, Product } from '@/types';

const props = defineProps<{ product: Product; presets: Preset[] }>();

// Warna pilihan pengguna dan riwayat undo/redo ada di store Pinia,
// jadi tetap ada saat pindah halaman dan kembali lagi.
const design = useDesignStore();

watch(() => props.product.slug, design.open, { immediate: true });

// Id tombol yang sedang dipilih, atau null jika belum ada.
const selectedId = ref<string | null>(null);

// Nama grup yang akan diwarnai sekaligus.
const selectedGroup = ref(props.product.options.groups[0].name);

// Panel scan foto sedang terbuka atau tidak.
const isScanning = ref(false);

// Warna bawaan, lalu ditimpa warna pilihan pengguna.
const colors = computed(() => ({
    ...defaultColors(props.product),
    ...design.selections,
}));

const selectedPart = computed(() =>
    props.product.parts.find((part) => part.id === selectedId.value),
);

const selectedGroupColor = computed(
    () =>
        props.product.options.groups.find(
            (group) => group.name === selectedGroup.value,
        )?.color,
);

function paintSelected(event: Event) {
    if (!selectedId.value) {
        return;
    }

    design.paint([selectedId.value], (event.target as HTMLInputElement).value);
}

function paintGroup(event: Event) {
    const ids = props.product.parts
        .filter((part) => part.group === selectedGroup.value)
        .map((part) => part.id);

    design.paint(ids, (event.target as HTMLInputElement).value);
}

// Terapkan preset sebagai satu langkah undo. Warna yang tidak diatur preset,
// misalnya case pada set keycap, tetap seperti sebelumnya.
function applyPreset(preset: Preset) {
    design.replace({ ...design.selections, ...preset.colors });
}

// Contoh warna preset per grup, urut seperti grup layout, tanpa duplikat.
function swatches(preset: Preset): string[] {
    const groupColors = props.product.options.groups.map((group) => {
        const part = props.product.parts.find(
            (candidate) => candidate.group === group.name,
        );

        return part ? preset.colors[part.id] : undefined;
    });

    return [...new Set(groupColors.filter((color) => color !== undefined))];
}

// Ctrl+Z untuk undo, Ctrl+Y atau Ctrl+Shift+Z untuk redo (Cmd di Mac).
useEventListener(window, 'keydown', (event: KeyboardEvent) => {
    if (!(event.ctrlKey || event.metaKey)) {
        return;
    }

    const key = event.key.toLowerCase();

    if (key === 'z' && !event.shiftKey) {
        event.preventDefault();
        design.undo();
    } else if (key === 'y' || (key === 'z' && event.shiftKey)) {
        event.preventDefault();
        design.redo();
    }
});
</script>

<template>
    <Head :title="product.name" />

    <main class="mx-auto max-w-5xl space-y-4 p-6">
        <div class="flex items-baseline justify-between gap-3">
            <h1 class="text-2xl font-semibold">{{ product.name }}</h1>
            <Link :href="index()" class="text-sm underline">Ganti layout</Link>
        </div>

        <div class="flex items-center gap-3">
            <label for="key-color" class="text-sm">
                {{
                    selectedPart
                        ? `Warna ${selectedPart.label || selectedPart.id}`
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
                @change="design.finishPainting"
            />
        </div>

        <div class="flex items-center gap-3">
            <label for="group" class="text-sm">Warna grup</label>
            <select
                id="group"
                v-model="selectedGroup"
                class="rounded border bg-transparent px-2 py-1 text-sm"
            >
                <option
                    v-for="group in product.options.groups"
                    :key="group.name"
                    :value="group.name"
                >
                    {{ group.name }}
                </option>
            </select>
            <input
                type="color"
                aria-label="Warna grup"
                :value="selectedGroupColor"
                class="h-9 w-14 cursor-pointer"
                @input="paintGroup"
                @change="design.finishPainting"
            />
            <button
                type="button"
                class="rounded border px-3 py-1 text-sm"
                @click="design.replace({})"
            >
                Reset
            </button>
            <button
                type="button"
                title="Undo (Ctrl+Z)"
                class="rounded border px-3 py-1 text-sm disabled:opacity-40"
                :disabled="!design.canUndo"
                @click="design.undo"
            >
                Undo
            </button>
            <button
                type="button"
                title="Redo (Ctrl+Y)"
                class="rounded border px-3 py-1 text-sm disabled:opacity-40"
                :disabled="!design.canRedo"
                @click="design.redo"
            >
                Redo
            </button>
            <button
                v-if="!isScanning"
                type="button"
                class="rounded border px-3 py-1 text-sm"
                @click="isScanning = true"
            >
                Scan dari foto
            </button>
        </div>

        <div v-if="presets.length" class="flex flex-wrap items-center gap-2">
            <span class="text-sm">Preset</span>
            <button
                v-for="preset in presets"
                :key="preset.slug"
                type="button"
                class="flex items-center gap-2 rounded border px-3 py-1 text-sm"
                @click="applyPreset(preset)"
            >
                <span class="flex -space-x-1" aria-hidden="true">
                    <span
                        v-for="color in swatches(preset)"
                        :key="color"
                        class="size-3 rounded-full border border-foreground/20"
                        :style="{ backgroundColor: color }"
                    />
                </span>
                {{ preset.name }}
            </button>
        </div>

        <PhotoScan
            v-if="isScanning"
            :product="product"
            @apply="
                design.replace($event);
                isScanning = false;
            "
            @cancel="isScanning = false"
        />

        <ProductCanvas
            :parts="product.parts"
            :colors="colors"
            :selected-id="selectedId"
            @select="selectedId = $event"
        />
    </main>
</template>
