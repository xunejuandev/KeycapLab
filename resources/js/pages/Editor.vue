<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Redo2, Undo2 } from '@lucide/vue';
import { useEventListener, useTimeoutFn } from '@vueuse/core';
import { motion, MotionConfig } from 'motion-v';
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue';
import EditorPopover from '@/components/EditorPopover.vue';
import PhotoScan from '@/components/PhotoScan.vue';
import ProductCanvas from '@/components/ProductCanvas.vue';
import { Toaster } from '@/components/ui/sonner';
import { defaultColors, groupColor, inkOn } from '@/lib/colors';
import { createDesignCode, readDesignCode } from '@/lib/designCode';
import { dashboard, home } from '@/routes';
import { store, update } from '@/routes/designs';
import {
    destroy as stopSharing,
    store as startSharing,
} from '@/routes/designs/share';
import { index, login } from '@/routes/editor';
import { show as sharedDesign } from '@/routes/shared-designs';
import { useDesignStore } from '@/stores/design';
import type { Part, Preset, Product, SavedDesign } from '@/types';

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

// Mode kuas: setiap tombol yang ditekan langsung diwarnai dengan warna kuas.
const isBrushing = ref(false);
const brushColor = ref('#ff6b8b');

const modes = [
    { label: 'Pilih tombol', isBrush: false },
    { label: 'Kuas', isBrush: true },
];

// Panel yang sedang terbuka.
const isScanning = ref(false);
const isPastingCode = ref(false);
const isSaving = ref(false);

// Warna bawaan, lalu ditimpa warna pilihan pengguna.
const colors = computed(() => ({
    ...defaultColors(props.product),
    ...designStore.selections,
}));

const selectedPart = computed(() =>
    props.product.parts.find((part) => part.id === selectedId.value),
);

// Nama part untuk pengguna; part tanpa label memakai nama grupnya.
function partName(part: Part) {
    return (
        part.label ||
        props.product.options.groups.find((group) => group.name === part.group)
            ?.label ||
        part.id
    );
}

const hint = computed(() => {
    if (isBrushing.value) {
        return 'Tekan tombol mana pun untuk mewarnainya.';
    }

    return selectedPart.value
        ? `${partName(selectedPart.value)} terpilih. Ubah warnanya di panel.`
        : 'Tekan satu tombol untuk memilih.';
});

// Warna di pemilih warna: warna kuas, atau warna tombol yang dipilih.
const currentColor = computed(() => {
    if (isBrushing.value) {
        return brushColor.value;
    }

    return selectedPart.value ? colors.value[selectedPart.value.id] : undefined;
});

// Warna yang sudah dipakai, dari yang paling banyak, untuk dipakai lagi.
const usedColors = computed(() => {
    const counts = new Map<string, number>();

    props.product.parts.forEach((part) => {
        const color = colors.value[part.id];

        counts.set(color, (counts.get(color) ?? 0) + 1);
    });

    return [...counts]
        .sort(([, first], [, second]) => second - first)
        .slice(0, 12)
        .map(([color]) => color);
});

const groups = computed(() =>
    props.product.options.groups.map((group) => {
        // Huruf contoh diambil dari tombol terlebar di grup ini.
        const widest = props.product.parts
            .filter((part) => part.group === group.name)
            .reduce((first, second) => (second.w > first.w ? second : first));

        return {
            ...group,
            legend: widest.label,
            color:
                groupColor(props.product.parts, colors.value, group.name) ??
                group.color,
        };
    }),
);

// Latar keyboard ikut warna aksen desain, dimudakan supaya warna tombol
// tetap mudah dinilai.
const stageColor = computed(() => {
    const accent = groupColor(props.product.parts, colors.value, 'accent');

    return accent ? `color-mix(in srgb, ${accent} 45%, #ffffff)` : undefined;
});

function pressPart(id: string) {
    if (isBrushing.value) {
        designStore.paint([id], brushColor.value);
        designStore.finishPainting();
    } else {
        selectedId.value = id;
    }
}

function setColor(color: string) {
    if (isBrushing.value) {
        brushColor.value = color;
    } else if (selectedId.value) {
        designStore.paint([selectedId.value], color);
    }
}

function pickUsedColor(color: string) {
    setColor(color);
    designStore.finishPainting();
}

function paintGroup(group: string, color: string) {
    const ids = props.product.parts
        .filter((part) => part.group === group)
        .map((part) => part.id);

    designStore.paint(ids, color);
}

// Warna baru menyapu keyboard hanya saat semua warna diganti sekaligus.
// Mewarnai, undo, dan redo tetap seketika.
const isSweeping = ref(false);
const { start: endSweepLater } = useTimeoutFn(
    () => (isSweeping.value = false),
    600,
    { immediate: false },
);

function replaceColors(newColors: Record<string, string>) {
    isSweeping.value = true;
    endSweepLater();
    designStore.replace(newColors);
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

    const options = {
        preserveScroll: true,
        onSuccess: () => (isSaving.value = false),
    };

    if (props.design && !asNew) {
        form.put(update(props.design.id).url, options);
    } else {
        form.post(store().url, options);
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

const designCode = computed(() =>
    createDesignCode(props.product, colors.value),
);

const pastedCode = ref('');
const pastedCodeError = ref('');

// Terapkan kode dari kotak teks sebagai satu langkah undo.
function usePastedCode() {
    try {
        replaceColors(readDesignCode(props.product, pastedCode.value));
        pastedCode.value = '';
        pastedCodeError.value = '';
        isPastingCode.value = false;
    } catch (error) {
        pastedCodeError.value = (error as Error).message;
    }
}

const stage = useTemplateRef('stage');

// Foto dibuka di tempat keyboard supaya sudutnya mudah ditandai. Di HP tempat
// itu ada di atas panel, jadi layar digulir ke sana.
async function openScan() {
    isScanning.value = true;
    await nextTick();
    stage.value?.scrollIntoView({ block: 'nearest' });
}

// Terapkan preset sebagai satu langkah undo. Warna yang tidak diatur preset,
// misalnya case pada set keycap, tetap seperti sebelumnya.
function applyPreset(preset: Preset) {
    replaceColors({ ...designStore.selections, ...preset.colors });
}

// Preset yang warnanya sama persis dengan desain sekarang.
const activePreset = computed(
    () =>
        props.presets.find((preset) =>
            Object.entries(preset.colors).every(
                ([id, color]) => colors.value[id] === color,
            ),
        )?.slug,
);

// Contoh warna preset: satu per grup, tanpa grup dasar seperti case.
function swatches(preset: Preset): string[] {
    return props.product.options.groups
        .filter((group) =>
            props.product.parts.some(
                (part) => part.group === group.name && part.label,
            ),
        )
        .map((group) =>
            groupColor(props.product.parts, preset.colors, group.name),
        )
        .filter((color) => color !== undefined);
}

// Ctrl+Z untuk undo, Ctrl+Y atau Ctrl+Shift+Z untuk redo (Cmd di Mac).
useEventListener(window, 'keydown', (event: KeyboardEvent) => {
    // Di kotak teks, Ctrl+Z tetap milik teks itu sendiri.
    const isTyping =
        event.target instanceof HTMLInputElement &&
        event.target.type !== 'color';

    if (isTyping || !(event.ctrlKey || event.metaKey)) {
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
    <Head :title="design?.name ?? product.name" />

    <MotionConfig reduced-motion="user">
        <div
            class="light flex min-h-dvh flex-col bg-background text-foreground scheme-light"
        >
            <header
                class="relative z-10 flex flex-wrap items-center gap-x-5 gap-y-2 border-b px-5 py-2"
            >
                <Link
                    :href="home()"
                    class="inline-flex min-h-11 items-center text-xl font-bold tracking-tight"
                >
                    KeycapLab
                </Link>
                <h1 class="max-w-60 truncate font-medium">
                    {{ design?.name ?? product.name }}
                </h1>
                <Link
                    :href="index()"
                    class="inline-flex min-h-11 items-center text-muted-foreground underline underline-offset-3"
                >
                    Ganti layout
                </Link>

                <div class="ml-auto flex items-center gap-2">
                    <button
                        type="button"
                        aria-label="Undo"
                        title="Undo (Ctrl+Z)"
                        class="grid size-11 cursor-pointer place-items-center rounded-lg hover:bg-muted disabled:cursor-not-allowed disabled:opacity-35"
                        :disabled="!designStore.canUndo"
                        @click="designStore.undo"
                    >
                        <Undo2 class="size-5" />
                    </button>
                    <button
                        type="button"
                        aria-label="Redo"
                        title="Redo (Ctrl+Y)"
                        class="grid size-11 cursor-pointer place-items-center rounded-lg hover:bg-muted disabled:cursor-not-allowed disabled:opacity-35"
                        :disabled="!designStore.canRedo"
                        @click="designStore.redo"
                    >
                        <Redo2 class="size-5" />
                    </button>

                    <EditorPopover label="Bagikan desain">
                        <template #trigger>
                            <button type="button" class="btn-outline">
                                Bagikan
                            </button>
                        </template>

                        <div class="flex flex-col gap-2">
                            <label for="design-code" class="font-medium">
                                Kode desain
                            </label>
                            <div class="flex gap-2">
                                <input
                                    id="design-code"
                                    readonly
                                    :value="designCode"
                                    class="field flex-1 bg-muted text-ellipsis"
                                    @focus="
                                        (
                                            $event.target as HTMLInputElement
                                        ).select()
                                    "
                                />
                                <button
                                    type="button"
                                    class="btn-keycap min-w-22"
                                    @click="copyText(designCode, 'design-code')"
                                >
                                    {{
                                        copiedInputId === 'design-code'
                                            ? 'Tersalin'
                                            : 'Salin'
                                    }}
                                </button>
                            </div>
                            <p class="text-sm text-muted-foreground">
                                Temanmu menempel kode ini di editor layout yang
                                sama.
                            </p>
                        </div>

                        <div class="flex flex-col gap-2 border-t pt-4">
                            <template v-if="design?.share_slug">
                                <label for="share-link" class="font-medium">
                                    Link publik
                                </label>
                                <div class="flex gap-2">
                                    <input
                                        id="share-link"
                                        readonly
                                        :value="shareUrl"
                                        class="field flex-1 bg-muted text-ellipsis"
                                        @focus="
                                            (
                                                $event.target as HTMLInputElement
                                            ).select()
                                        "
                                    />
                                    <button
                                        type="button"
                                        class="btn-keycap min-w-22"
                                        @click="
                                            copyText(shareUrl, 'share-link')
                                        "
                                    >
                                        {{
                                            copiedInputId === 'share-link'
                                                ? 'Tersalin'
                                                : 'Salin'
                                        }}
                                    </button>
                                </div>
                                <button
                                    type="button"
                                    class="min-h-11 cursor-pointer self-start text-sm text-muted-foreground underline underline-offset-3"
                                    @click="
                                        router.delete(
                                            stopSharing(design.id).url,
                                            { preserveScroll: true },
                                        )
                                    "
                                >
                                    Berhenti berbagi
                                </button>
                            </template>
                            <template v-else>
                                <span class="font-medium">Link publik</span>
                                <button
                                    v-if="design"
                                    type="button"
                                    class="btn-outline"
                                    @click="
                                        router.post(
                                            startSharing(design.id).url,
                                            {},
                                            { preserveScroll: true },
                                        )
                                    "
                                >
                                    Buat link
                                </button>
                                <p v-else class="text-sm text-muted-foreground">
                                    <template v-if="$page.props.auth.user">
                                        Simpan desain dulu untuk membuat link.
                                    </template>
                                    <template v-else>
                                        <Link
                                            :href="login(product.slug)"
                                            class="text-foreground underline underline-offset-3"
                                            >Masuk</Link
                                        >
                                        dan simpan desain untuk membuat link.
                                    </template>
                                </p>
                            </template>
                        </div>
                    </EditorPopover>

                    <EditorPopover
                        v-model:open="isSaving"
                        label="Simpan desain"
                    >
                        <template #trigger>
                            <button type="button" class="btn-keycap">
                                Simpan
                            </button>
                        </template>

                        <form
                            v-if="$page.props.auth.user"
                            class="flex flex-col gap-3"
                            @submit.prevent="save()"
                        >
                            <label for="design-name" class="font-medium">
                                Nama desain
                            </label>
                            <input
                                id="design-name"
                                v-model="form.name"
                                required
                                maxlength="100"
                                class="field"
                            />
                            <p
                                v-if="
                                    form.errors.name || form.errors.selections
                                "
                                role="alert"
                                class="text-sm text-red-700"
                            >
                                {{ form.errors.name ?? form.errors.selections }}
                            </p>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="mb-1 btn-keycap"
                            >
                                {{ design ? 'Simpan perubahan' : 'Simpan' }}
                            </button>
                            <button
                                v-if="design"
                                type="button"
                                :disabled="form.processing"
                                class="btn-outline"
                                @click="save(true)"
                            >
                                Simpan sebagai baru
                            </button>
                            <Link
                                :href="dashboard()"
                                class="inline-flex min-h-11 items-center self-start text-muted-foreground underline underline-offset-3"
                            >
                                Desain saya
                            </Link>
                        </form>
                        <div v-else class="flex flex-col gap-3">
                            <p>
                                Masuk untuk menyimpan. Warna yang sudah kamu
                                pilih tidak hilang.
                            </p>
                            <Link
                                :href="login(product.slug)"
                                class="mb-1 btn-keycap"
                            >
                                Masuk
                            </Link>
                        </div>
                    </EditorPopover>
                </div>
            </header>

            <main class="flex flex-1 flex-col lg:flex-row">
                <section
                    ref="stage"
                    aria-label="Keyboard"
                    class="min-w-0 flex-1 px-5 pt-6 pb-8 transition-colors duration-300 motion-reduce:transition-none lg:px-8 lg:pt-20"
                    :style="{ backgroundColor: stageColor }"
                >
                    <PhotoScan
                        v-if="isScanning"
                        :product="product"
                        class="mx-auto max-w-4xl"
                        @apply="
                            replaceColors($event);
                            isScanning = false;
                        "
                        @cancel="isScanning = false"
                    />
                    <div v-else class="flex flex-col gap-4 lg:sticky lg:top-8">
                        <div class="-mx-5 overflow-x-auto px-5 pb-3">
                            <ProductCanvas
                                :parts="product.parts"
                                :colors="colors"
                                :selected-id="isBrushing ? null : selectedId"
                                :sweep="isSweeping"
                                @select="pressPart"
                            />
                        </div>
                        <p
                            aria-live="polite"
                            class="text-center text-[17px] font-medium"
                        >
                            {{ hint }}
                        </p>
                    </div>
                </section>

                <aside
                    aria-label="Pengaturan warna"
                    class="flex shrink-0 flex-col gap-6.5 p-5 lg:w-85"
                >
                    <div class="flex flex-col gap-3">
                        <div
                            role="group"
                            aria-label="Cara mewarnai"
                            class="grid grid-cols-2 gap-1 rounded-xl bg-secondary p-1"
                        >
                            <button
                                v-for="mode in modes"
                                :key="mode.label"
                                type="button"
                                :aria-pressed="isBrushing === mode.isBrush"
                                class="min-h-11 cursor-pointer rounded-lg font-medium aria-pressed:bg-background aria-pressed:shadow-sm"
                                @click="isBrushing = mode.isBrush"
                            >
                                {{ mode.label }}
                            </button>
                        </div>

                        <label
                            class="relative flex items-center gap-3.5 rounded-xl border p-2.5 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-brand"
                            :class="
                                currentColor
                                    ? 'cursor-pointer'
                                    : 'cursor-not-allowed'
                            "
                        >
                            <span
                                aria-hidden="true"
                                class="size-12 rounded-lg border border-black/20 bg-muted"
                                :style="{ backgroundColor: currentColor }"
                            />
                            <span class="flex flex-col">
                                <span class="font-medium">
                                    <template v-if="isBrushing">
                                        Warna kuas
                                    </template>
                                    <template v-else-if="selectedPart">
                                        {{ partName(selectedPart) }}
                                    </template>
                                    <template v-else>
                                        Belum ada tombol dipilih
                                    </template>
                                </span>
                                <span
                                    class="text-muted-foreground tabular-nums"
                                >
                                    {{ currentColor ?? 'Tekan satu tombol' }}
                                </span>
                            </span>
                            <span
                                v-if="currentColor"
                                aria-hidden="true"
                                class="ml-auto text-muted-foreground"
                            >
                                Ubah
                            </span>
                            <input
                                type="color"
                                aria-label="Pilih warna"
                                :disabled="!currentColor"
                                :value="currentColor ?? '#000000'"
                                class="absolute inset-0 size-full cursor-[inherit] opacity-0"
                                @input="
                                    setColor(
                                        ($event.target as HTMLInputElement)
                                            .value,
                                    )
                                "
                                @change="designStore.finishPainting"
                            />
                        </label>

                        <div class="flex flex-col gap-2">
                            <h2 class="text-muted-foreground">
                                Warna di desain ini
                            </h2>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="color in usedColors"
                                    :key="color"
                                    type="button"
                                    :aria-label="`Pakai warna ${color}`"
                                    :disabled="!currentColor"
                                    class="size-11 cursor-pointer rounded-lg border border-black/20 outline-offset-2 disabled:cursor-not-allowed"
                                    :class="{
                                        'ring-3 ring-brand ring-offset-2':
                                            color === currentColor,
                                    }"
                                    :style="{ backgroundColor: color }"
                                    @click="pickUsedColor(color)"
                                />
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2.5">
                        <h2 class="text-[17px] font-bold">Per grup</h2>
                        <div class="grid grid-cols-4 gap-2">
                            <label
                                v-for="group in groups"
                                :key="group.name"
                                class="relative flex cursor-pointer flex-col items-center gap-1.5 rounded-lg text-sm has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-brand"
                            >
                                <span
                                    aria-hidden="true"
                                    class="h-12 w-full rounded-lg border border-black/20 px-2 py-1.5 text-[13px] leading-none font-medium"
                                    :class="{ 'border-b-8': group.legend }"
                                    :style="{
                                        backgroundColor: group.color,
                                        color: inkOn(group.color),
                                    }"
                                    >{{ group.legend }}</span
                                >
                                {{ group.label }}
                                <input
                                    type="color"
                                    :aria-label="`Warna grup ${group.label}`"
                                    :value="group.color"
                                    class="absolute inset-0 size-full cursor-pointer opacity-0"
                                    @input="
                                        paintGroup(
                                            group.name,
                                            ($event.target as HTMLInputElement)
                                                .value,
                                        )
                                    "
                                    @change="designStore.finishPainting"
                                />
                            </label>
                        </div>
                    </div>

                    <div v-if="presets.length" class="flex flex-col gap-2.5">
                        <h2 class="text-[17px] font-bold">Preset</h2>
                        <div class="grid grid-cols-2 gap-2.5">
                            <button
                                v-for="preset in presets"
                                :key="preset.slug"
                                type="button"
                                :aria-pressed="activePreset === preset.slug"
                                class="relative flex cursor-pointer flex-col gap-1.5 rounded-xl border px-2.5 py-2 text-left outline-offset-4 hover:bg-muted"
                                @click="applyPreset(preset)"
                            >
                                <motion.span
                                    v-if="activePreset === preset.slug"
                                    layout-id="active-preset"
                                    :transition="{
                                        duration: 0.25,
                                        ease: 'easeOut',
                                    }"
                                    class="pointer-events-none absolute -inset-0.5 rounded-xl border-3 border-brand"
                                />
                                <span
                                    aria-hidden="true"
                                    class="flex w-full gap-0.75"
                                >
                                    <span
                                        v-for="(color, position) in swatches(
                                            preset,
                                        )"
                                        :key="position"
                                        class="h-5.5 flex-1 rounded-[5px] border border-b-5 border-black/20"
                                        :style="{ backgroundColor: color }"
                                    />
                                </span>
                                {{ preset.name }}
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2.5">
                        <h2 class="text-[17px] font-bold">Ambil warna dari</h2>
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                class="btn-outline"
                                :disabled="isScanning"
                                @click="openScan"
                            >
                                Foto
                            </button>
                            <button
                                type="button"
                                class="btn-outline"
                                :aria-expanded="isPastingCode"
                                @click="isPastingCode = !isPastingCode"
                            >
                                Kode desain
                            </button>
                        </div>
                        <form
                            v-if="isPastingCode"
                            class="flex flex-col gap-2.5 rounded-xl bg-muted p-3.5 pb-4.5"
                            @submit.prevent="usePastedCode"
                        >
                            <label
                                for="pasted-code"
                                class="text-sm text-muted-foreground"
                            >
                                Tempel kode untuk {{ product.name }}
                            </label>
                            <input
                                id="pasted-code"
                                v-model="pastedCode"
                                autocomplete="off"
                                :placeholder="`${product.slug}:…`"
                                class="field"
                            />
                            <p
                                v-if="pastedCodeError"
                                role="alert"
                                class="text-sm text-red-700"
                            >
                                {{ pastedCodeError }}
                            </p>
                            <button
                                type="submit"
                                :disabled="!pastedCode.trim()"
                                class="btn-keycap"
                            >
                                Pakai kode
                            </button>
                        </form>
                    </div>

                    <button
                        type="button"
                        class="min-h-11 cursor-pointer self-start text-muted-foreground underline underline-offset-3"
                        @click="replaceColors({})"
                    >
                        Kembalikan ke warna awal
                    </button>
                </aside>
            </main>

            <Toaster theme="light" />
        </div>
    </MotionConfig>
</template>
