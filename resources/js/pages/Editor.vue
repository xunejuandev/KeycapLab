<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import PhotoScan from '@/components/PhotoScan.vue';
import ProductCanvas from '@/components/ProductCanvas.vue';
import { defaultColors } from '@/lib/colors';
import { index } from '@/routes/editor';
import type { Product } from '@/types';

const props = defineProps<{ product: Product }>();

// Warna pilihan pengguna, per id tombol. Contoh: { 'r0-k0': '#ef4444' }
const selections = ref<Record<string, string>>({});

// Id tombol yang sedang dipilih, atau null jika belum ada.
const selectedId = ref<string | null>(null);

// Nama grup yang akan diwarnai sekaligus.
const selectedGroup = ref(props.product.options.groups[0].name);

// Panel scan foto sedang terbuka atau tidak.
const isScanning = ref(false);

// Warna bawaan, lalu ditimpa warna pilihan pengguna.
const colors = computed(() => ({
    ...defaultColors(props.product),
    ...selections.value,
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

    const color = (event.target as HTMLInputElement).value;

    selections.value[selectedId.value] = color;
}

function paintGroup(event: Event) {
    const color = (event.target as HTMLInputElement).value;

    props.product.parts
        .filter((part) => part.group === selectedGroup.value)
        .forEach((part) => {
            selections.value[part.id] = color;
        });
}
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
            />
            <button
                type="button"
                class="rounded border px-3 py-1 text-sm"
                @click="selections = {}"
            >
                Reset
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

        <PhotoScan
            v-if="isScanning"
            :product="product"
            @apply="
                selections = $event;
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
