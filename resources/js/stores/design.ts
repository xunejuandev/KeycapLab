import { defineStore } from 'pinia';
import { computed, ref } from 'vue';

// Warna pilihan pengguna, per id part. Contoh: { 'r0-k0': '#ef4444' }
export type Selections = Record<string, string>;

interface Design {
    selections: Selections;
    // Keadaan sebelumnya (untuk undo) dan sesudahnya (untuk redo).
    past: Selections[];
    future: Selections[];
}

// Batas langkah undo, supaya memori tidak terus bertambah.
const HISTORY_LIMIT = 100;

// Desain yang sedang dikerjakan, satu per layout, selama tab browser terbuka.
// Hilang saat halaman di-refresh; penyimpanan permanen ada di tahap 7.
export const useDesignStore = defineStore('design', () => {
    const designs = ref<Record<string, Design>>({});
    const currentSlug = ref('');

    // True selama color picker sedang digeser, supaya satu geseran
    // tercatat sebagai satu langkah undo, bukan puluhan.
    let isPainting = false;

    const current = computed(
        () =>
            designs.value[currentSlug.value] ?? {
                selections: {},
                past: [],
                future: [],
            },
    );

    const selections = computed(() => current.value.selections);
    const canUndo = computed(() => current.value.past.length > 0);
    const canRedo = computed(() => current.value.future.length > 0);

    // Buka desain dengan kunci tertentu (slug layout atau desain tersimpan).
    // `initial` hanya dipakai saat desain itu pertama kali dibuka di tab ini.
    function open(key: string, initial: Selections = {}) {
        designs.value[key] ??= {
            selections: { ...initial },
            past: [],
            future: [],
        };
        currentSlug.value = key;
        isPainting = false;
    }

    function record() {
        const design = current.value;

        design.past.push({ ...design.selections });

        if (design.past.length > HISTORY_LIMIT) {
            design.past.shift();
        }

        design.future = [];
    }

    // Warnai beberapa part. Panggil `finishPainting` saat geseran selesai.
    function paint(ids: string[], color: string) {
        if (!isPainting) {
            record();
            isPainting = true;
        }

        ids.forEach((id) => {
            current.value.selections[id] = color;
        });
    }

    function finishPainting() {
        isPainting = false;
    }

    // Ganti semua warna sekaligus, misalnya hasil scan atau Reset ({}).
    function replace(colors: Selections) {
        isPainting = false;

        if (JSON.stringify(colors) === JSON.stringify(selections.value)) {
            return;
        }

        record();
        current.value.selections = { ...colors };
    }

    function undo() {
        const design = current.value;
        const previous = design.past.pop();

        isPainting = false;

        if (previous) {
            design.future.push(design.selections);
            design.selections = previous;
        }
    }

    function redo() {
        const design = current.value;
        const next = design.future.pop();

        isPainting = false;

        if (next) {
            design.past.push(design.selections);
            design.selections = next;
        }
    }

    return {
        selections,
        canUndo,
        canRedo,
        open,
        paint,
        finishPainting,
        replace,
        undo,
        redo,
    };
});
