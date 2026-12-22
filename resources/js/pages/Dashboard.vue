<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import ProductCanvas from '@/components/ProductCanvas.vue';
import { dashboard } from '@/routes';
import { destroy, show } from '@/routes/designs';
import { index } from '@/routes/editor';
import type { DesignSummary } from '@/types';

defineProps<{ designs: DesignSummary[] }>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Desain saya',
                href: dashboard(),
            },
        ],
    },
});

const dateFormat = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

function remove(design: DesignSummary) {
    if (confirm(`Hapus desain "${design.name}"? Ini tidak bisa dibatalkan.`)) {
        router.delete(destroy(design.id).url, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Desain saya" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex items-baseline justify-between gap-3">
            <h1 class="text-xl font-semibold">Desain saya</h1>
            <Link :href="index()" class="text-sm underline"
                >Buat desain baru</Link
            >
        </div>

        <p v-if="!designs.length" class="text-sm text-muted-foreground">
            Belum ada desain. Pilih layout, warnai, lalu klik Simpan.
        </p>

        <ul v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <li
                v-for="design in designs"
                :key="design.id"
                class="flex flex-col gap-3 rounded-lg border p-4"
            >
                <Link :href="show(design.id)" class="block">
                    <ProductCanvas
                        :parts="design.parts"
                        :colors="design.selections"
                        readonly
                        aria-hidden="true"
                    />
                </Link>
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <Link
                            :href="show(design.id)"
                            class="block truncate font-medium hover:underline"
                        >
                            {{ design.name }}
                        </Link>
                        <p class="text-xs text-muted-foreground">
                            {{ dateFormat.format(new Date(design.updated_at)) }}
                            <span v-if="design.share_slug"> · Dibagikan</span>
                        </p>
                    </div>
                    <button
                        type="button"
                        class="text-sm text-red-600 underline"
                        @click="remove(design)"
                    >
                        Hapus
                    </button>
                </div>
            </li>
        </ul>
    </div>
</template>
