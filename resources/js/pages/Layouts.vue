<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import ProductCanvas from '@/components/ProductCanvas.vue';
import { defaultColors } from '@/lib/colors';
import { show } from '@/routes/editor';
import type { Product } from '@/types';

defineProps<{ products: Product[] }>();
</script>

<template>
    <Head title="Pilih layout" />

    <main class="mx-auto max-w-5xl space-y-6 p-6">
        <h1 class="text-2xl font-semibold">Pilih layout</h1>

        <ul class="grid gap-6 sm:grid-cols-2">
            <li v-for="product in products" :key="product.slug">
                <Link
                    :href="show(product.slug)"
                    class="flex h-full flex-col justify-between gap-4 rounded-lg border p-4 hover:border-foreground/40"
                >
                    <ProductCanvas
                        :parts="product.parts"
                        :colors="defaultColors(product)"
                        readonly
                        aria-hidden="true"
                    />
                    <span class="font-medium">{{ product.name }}</span>
                </Link>
            </li>
        </ul>
    </main>
</template>
