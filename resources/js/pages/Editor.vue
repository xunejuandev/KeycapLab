<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useEventListener } from '@vueuse/core';
import { computed, nextTick, ref, watch } from 'vue';
import PhotoScan from '@/components/PhotoScan.vue';
import ProductCanvas from '@/components/ProductCanvas.vue';
import { Toaster } from '@/components/ui/sonner';
import { defaultColors } from '@/lib/colors';
import { createDesignCode, readDesignCode } from '@/lib/designCode';
import { dashboard } from '@/routes';
import { store, update } from '@/routes/designs';
import {
    destroy as stopSharing,
    store as startSharing,
} from '@/routes/designs/share';
import { index, login } from '@/routes/editor';
import { show as sharedDesign } from '@/routes/shared-designs';
import { useDesignStore } from '@/stores/design';
import type { Preset, Product, SavedDesign } from '@/types';

const props = defineProps<{
    product: Product;
    presets: Preset[];
    // Ada jika editor membuka desain tersimpan.
    design?: SavedDesign;
}>();

// Warna pilihan pengguna dan riwayat undo/redo ada di store Pinia,
// jadi tetap ada saat pindah halaman dan kembali lagi.
const designStore = useDesignStore();

// Desain tersimpan punya tempat sendiri di store, terpisah dari draf layout.
watch(
    () => (props.design ? `design-${props.design.id}` : props.product.slug),
    (key) => designStore.open(key, props.design?.selections),
    { immediate: true },
);

// Id tombol yang sedang dipilih, atau null jika belum ada.
const selectedId = ref<string | null>(null);

// Nama grup yang akan diwarnai sekaligus.
const selectedGroup = ref(props.product.options.groups[0]?.name ?? '');

// Panel scan foto sedang terbuka atau tidak.
const isScanning = ref(false);

// Warna bawaan, lalu ditimpa warna pilihan pengguna.
const colors = computed(() => ({
    ...defaultColors(props.product),
    ...designStore.selections,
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

    designStore.paint(
        [selectedId.value],
        (event.target as HTMLInputElement).value,
    );
}

function paintGroup(event: Event) {
    const ids = props.product.parts
        .filter((part) => part.group === selectedGroup.value)
        .map((part) => part.id);

    designStore.paint(ids, (event.target as HTMLInputElement).value);
}

const form = useForm<{ name: string; selections?: Record<string, string> }>({
    name: props.design?.name ?? props.product.name,
});

// Simpan warna lengkap, supaya desain tidak bergantung pada warna bawaan
// layout yang bisa berubah. `asNew` membuat salinan dari desain yang dibuka.
function save(asNew = false) {
    form.transform((data) => ({
        ...data,
        selections: colors.value,
        ...(props.design
            ? { design: props.design.id }
            : { product: props.product.slug }),
    }));

    if (props.design && !asNew) {
        form.put(update(props.design.id).url, { preserveScroll: true });
    } else {
        form.post(store().url, { preserveScroll: true });
    }
}

const shareUrl = computed(() =>
    props.design?.share_slug
        ? new URL(sharedDesign(props.design.share_slug).url, location.origin)
              .href
        : '',
);

// Id kotak teks yang isinya baru saja tersalin, untuk label "Tersalin".
const copiedInputId = ref<string | null>(null);

// Clipboard hanya tersedia di HTTPS atau localhost. Jika gagal, pilih teks
// di kotak supaya bisa disalin manual.
async function copyText(text: string, inputId: string) {
    try {
        await navigator.clipboard.writeText(text);
        copiedInputId.value = inputId;
        setTimeout(() => (copiedInputId.value = null), 2000);
    } catch {
        (document.getElementById(inputId) as HTMLInputElement).select();
    }
}

const designCode = ref('');
const designCodeError = ref('');

// Isi kotak dengan kode desain sekarang, lalu salin.
async function copyDesignCode() {
    designCode.value = createDesignCode(props.product, colors.value);
    designCodeError.value = '';
    await nextTick();
    await copyText(designCode.value, 'design-code');
}

// Terapkan kode dari kotak teks sebagai satu langkah undo.
function useDesignCode() {
    try {
        designStore.replace(readDesignCode(props.product, designCode.value));
        designCode.value = '';
        designCodeError.value = '';
    } catch (error) {
        designCodeError.value = (error as Error).message;
    }
}

// Terapkan preset sebagai satu langkah undo. Warna yang tidak diatur preset,
// misalnya case pada set keycap, tetap seperti sebelumnya.
function applyPreset(preset: Preset) {
    designStore.replace({ ...designStore.selections, ...preset.colors });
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
        designStore.undo();
    } else if (key === 'y' || (key === 'z' && event.shiftKey)) {
        event.preventDefault();
        designStore.redo();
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
                @change="designStore.finishPainting"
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
                @change="designStore.finishPainting"
            />
            <button
                type="button"
                class="rounded border px-3 py-1 text-sm"
                @click="designStore.replace({})"
            >
                Reset
            </button>
            <button
                type="button"
                title="Undo (Ctrl+Z)"
                class="rounded border px-3 py-1 text-sm disabled:opacity-40"
                :disabled="!designStore.canUndo"
                @click="designStore.undo"
            >
                Undo
            </button>
            <button
                type="button"
                title="Redo (Ctrl+Y)"
                class="rounded border px-3 py-1 text-sm disabled:opacity-40"
                :disabled="!designStore.canRedo"
                @click="designStore.redo"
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

        <form
            class="flex flex-wrap items-center gap-3"
            @submit.prevent="save()"
        >
            <template v-if="$page.props.auth.user">
                <label for="design-name" class="text-sm">Nama desain</label>
                <input
                    id="design-name"
                    v-model="form.name"
                    required
                    maxlength="100"
                    class="rounded border bg-transparent px-2 py-1 text-sm"
                />
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded border bg-foreground px-3 py-1 text-sm text-background disabled:opacity-40"
                >
                    Simpan
                </button>
                <button
                    v-if="design"
                    type="button"
                    :disabled="form.processing"
                    class="rounded border px-3 py-1 text-sm disabled:opacity-40"
                    @click="save(true)"
                >
                    Simpan sebagai baru
                </button>
                <Link :href="dashboard()" class="text-sm underline">
                    Desain saya
                </Link>
            </template>
            <Link v-else :href="login(product.slug)" class="text-sm underline">
                Masuk untuk menyimpan desain
            </Link>
            <p
                v-if="form.errors.name || form.errors.selections"
                class="w-full text-sm text-red-600"
            >
                {{ form.errors.name ?? form.errors.selections }}
            </p>
        </form>

        <div v-if="design" class="flex flex-wrap items-center gap-3">
            <template v-if="design.share_slug">
                <label for="share-link" class="text-sm">Link berbagi</label>
                <input
                    id="share-link"
                    readonly
                    :value="shareUrl"
                    class="min-w-0 flex-1 rounded border bg-transparent px-2 py-1 text-sm"
                    @focus="($event.target as HTMLInputElement).select()"
                />
                <button
                    type="button"
                    class="rounded border px-3 py-1 text-sm"
                    @click="copyText(shareUrl, 'share-link')"
                >
                    {{ copiedInputId === 'share-link' ? 'Tersalin' : 'Salin' }}
                </button>
                <button
                    type="button"
                    class="rounded border px-3 py-1 text-sm"
                    @click="
                        router.delete(stopSharing(design.id).url, {
                            preserveScroll: true,
                        })
                    "
                >
                    Berhenti berbagi
                </button>
            </template>
            <button
                v-else
                type="button"
                class="rounded border px-3 py-1 text-sm"
                @click="
                    router.post(
                        startSharing(design.id).url,
                        {},
                        { preserveScroll: true },
                    )
                "
            >
                Bagikan
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <label for="design-code" class="text-sm">Kode desain</label>
            <input
                id="design-code"
                v-model="designCode"
                placeholder="Tempel kode di sini"
                class="min-w-0 flex-1 rounded border bg-transparent px-2 py-1 text-sm"
                @focus="($event.target as HTMLInputElement).select()"
            />
            <button
                type="button"
                class="rounded border px-3 py-1 text-sm"
                @click="copyDesignCode"
            >
                {{
                    copiedInputId === 'design-code' ? 'Tersalin' : 'Salin kode'
                }}
            </button>
            <button
                type="button"
                :disabled="!designCode.trim()"
                class="rounded border px-3 py-1 text-sm disabled:opacity-40"
                @click="useDesignCode"
            >
                Pakai kode
            </button>
            <p v-if="designCodeError" class="w-full text-sm text-red-600">
                {{ designCodeError }}
            </p>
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
                designStore.replace($event);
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

        <Toaster />
    </main>
</template>
