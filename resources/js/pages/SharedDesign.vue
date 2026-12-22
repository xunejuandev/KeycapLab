<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import ProductCanvas from '@/components/ProductCanvas.vue';
import { index, show } from '@/routes/editor';
import { useDesignStore } from '@/stores/design';
import type { Part } from '@/types';

const props = defineProps<{
    design: {
        name: string;
        parts: Part[];
        selections: Record<string, string>;
    };
    // Null jika layout produknya sudah berubah sejak desain disimpan.
    remix: {
        product: string;
        selections: Record<string, string>;
    } | null;
}>();

const designStore = useDesignStore();

// Salin warna ke draf editor pengunjung sebagai satu langkah undo,
// jadi draf mereka sebelumnya masih bisa dikembalikan.
function useThisDesign() {
    if (!props.remix) {
        return;
    }

    designStore.open(props.remix.product);
    designStore.replace(props.remix.selections);
    router.visit(show(props.remix.product));
}
</script>

<template>
    <Head :title="design.name" />

    <main class="mx-auto max-w-5xl space-y-4 p-6">
        <div class="flex items-baseline justify-between gap-3">
            <h1 class="text-2xl font-semibold">{{ design.name }}</h1>
            <Link :href="index()" class="text-sm underline">
                Buat desain sendiri
            </Link>
        </div>

        <ProductCanvas
            :parts="design.parts"
            :colors="design.selections"
            readonly
        />

        <button
            v-if="remix"
            type="button"
            class="rounded border bg-foreground px-3 py-1 text-sm text-background"
            @click="useThisDesign"
        >
            Pakai desain ini
        </button>
        <p v-else class="text-sm text-muted-foreground">
            Layout desain ini sudah berubah, jadi warnanya tidak bisa dipakai
            ulang di editor.
        </p>
    </main>
</template>
