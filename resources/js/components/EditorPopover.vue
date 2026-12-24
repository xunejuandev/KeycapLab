<script setup lang="ts">
import { AnimatePresence, motion } from 'motion-v';
import { PopoverContent, PopoverRoot, PopoverTrigger } from 'reka-ui';

defineProps<{ label: string }>();

const open = defineModel<boolean>('open', { default: false });
</script>

<template>
    <PopoverRoot v-model:open="open">
        <PopoverTrigger as-child>
            <slot name="trigger" />
        </PopoverTrigger>
        <AnimatePresence>
            <PopoverContent
                v-if="open"
                force-mount
                as-child
                align="end"
                :side-offset="12"
                :collision-padding="16"
                :aria-label="label"
            >
                <motion.section
                    :initial="{ opacity: 0, y: -8, scale: 0.97 }"
                    :animate="{ opacity: 1, y: 0, scale: 1 }"
                    :exit="{ opacity: 0, y: -4, scale: 0.98 }"
                    :transition="{ duration: 0.18, ease: 'easeOut' }"
                    class="z-20 flex w-85 max-w-[calc(100vw-2rem)] origin-top-right flex-col gap-4 rounded-xl border bg-popover p-4.5 shadow-xl outline-none"
                >
                    <slot />
                </motion.section>
            </PopoverContent>
        </AnimatePresence>
    </PopoverRoot>
</template>
