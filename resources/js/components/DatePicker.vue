<script setup lang="ts">
// komponen ini dipakai pada halaman jadwal, buat janji, kasir, dan laporan untuk memilih tanggal.
// tanggal yang dipilih dikirim ke halaman pemanggil. halaman tersebut menentukan apakah filter diteruskan ke server.

import { computed, nextTick, ref, useId, watch } from 'vue';
import ClinicIcon from '@/components/ClinicIcon.vue';

const props = defineProps<{
    label: string;
    min?: string;
    max?: string;
    clearable?: boolean;
    inline?: boolean;
}>();
const model = defineModel<string>({ required: true });
const dialog = ref<HTMLDialogElement>();
const trigger = ref<HTMLButtonElement>();
const month = ref(selectedMonth());
watch(
    () => [model.value, props.min, props.max],
    () => {
        if (props.inline) month.value = selectedMonth();
    },
);
const titleId = useId();
const weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const monthFormat = new Intl.DateTimeFormat('id-ID', {
    month: 'long',
    year: 'numeric',
});
const dayFormat = new Intl.DateTimeFormat('id-ID', { dateStyle: 'full' });

function date(value: string) {
    return new Date(value + 'T12:00:00');
}

function iso(year: number, monthIndex: number, day: number) {
    const value = new Date(year, monthIndex, day, 12);
    return [
        value.getFullYear(),
        String(value.getMonth() + 1).padStart(2, '0'),
        String(value.getDate()).padStart(2, '0'),
    ].join('-');
}

const displayed = computed(() => date(month.value + '-01'));
const cells = computed(() => {
    const year = displayed.value.getFullYear();
    const monthIndex = displayed.value.getMonth();
    const gap = (displayed.value.getDay() + 6) % 7;
    const length = new Date(year, monthIndex + 1, 0).getDate();
    return Array.from({ length: gap + length }, (_, index) =>
        index < gap ? '' : iso(year, monthIndex, index - gap + 1),
    );
});
const canGoBack = computed(
    () => !props.min || month.value > props.min.slice(0, 7),
);
const canGoForward = computed(
    () => !props.max || month.value < props.max.slice(0, 7),
);

function moveMonth(offset: number) {
    month.value = iso(
        displayed.value.getFullYear(),
        displayed.value.getMonth() + offset,
        1,
    ).slice(0, 7);
}

function selectedMonth() {
    const selected = model.value;
    const today = new Date();
    return (
        selected &&
        (!props.min || selected >= props.min) &&
        (!props.max || selected <= props.max)
            ? selected
            : (props.min ??
              props.max ??
              iso(today.getFullYear(), today.getMonth(), today.getDate()))
    ).slice(0, 7);
}

async function open() {
    month.value = selectedMonth();
    await nextTick();
    dialog.value?.showModal();
    const entry =
        dialog.value?.querySelector<HTMLButtonElement>(
            '[data-selected]:not(:disabled)',
        ) ??
        dialog.value?.querySelector<HTMLButtonElement>(
            '[data-today]:not(:disabled)',
        ) ??
        dialog.value?.querySelector<HTMLButtonElement>(
            '[data-date]:not(:disabled)',
        );
    entry?.focus();
}

function select(value: string) {
    model.value = value;
    if (!props.inline) dialog.value?.close();
}
</script>

<template>
    <div class="field">
        <span v-if="!inline">{{ label }}</span>
        <button
            v-if="!inline"
            ref="trigger"
            type="button"
            aria-haspopup="dialog"
            :aria-label="
                label + (model ? ', ' + dayFormat.format(date(model)) : '')
            "
            class="flex min-h-11 w-full items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-left text-sm font-medium text-slate-800 transition-colors hover:border-slate-400 focus-visible:outline-2 focus-visible:outline-blue-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
            @click="open"
        >
            <ClinicIcon
                name="calendar"
                :size="18"
                class="shrink-0 text-slate-600 dark:text-slate-300"
            />
            <span>{{
                model ? dayFormat.format(date(model)) : 'Pilih tanggal'
            }}</span>
        </button>
        <component
            :is="inline ? 'div' : 'dialog'"
            ref="dialog"
            :role="inline ? 'group' : undefined"
            :aria-labelledby="titleId"
            class="rounded-xl border border-slate-200 bg-white p-3 text-slate-900 sm:p-4 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
            :class="
                inline
                    ? ''
                    : 'm-auto w-[calc(100%-2rem)] max-w-sm shadow-xl backdrop:bg-slate-950/55'
            "
            @close="trigger?.focus()"
            @click.self="!inline && dialog?.close()"
        >
            <div class="flex flex-col gap-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 :id="titleId" class="text-sm font-semibold">
                        {{ label }}
                    </h2>
                    <button
                        type="button"
                        v-if="!inline"
                        class="rounded-lg px-2 py-1 text-xs text-blue-800 hover:bg-blue-50 dark:text-blue-200 dark:hover:bg-blue-900"
                        @click="dialog?.close()"
                    >
                        Tutup
                    </button>
                </div>
                <div
                    class="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-1 border-y border-slate-200 py-1 text-center text-xs dark:border-slate-700"
                >
                    <button
                        type="button"
                        class="min-h-9 rounded-md px-1 font-medium text-slate-700 transition-colors focus-visible:outline-2 focus-visible:outline-blue-600 enabled:hover:bg-slate-100 dark:text-slate-200 dark:enabled:hover:bg-slate-800"
                        aria-label="Bulan sebelumnya"
                        :disabled="!canGoBack"
                        @click="moveMonth(-1)"
                    >
                        <span aria-hidden="true" class="text-lg leading-none"
                            >‹</span
                        >
                    </button>
                    <p class="text-sm font-semibold" aria-live="polite">
                        {{ monthFormat.format(displayed) }}
                    </p>
                    <button
                        type="button"
                        class="min-h-9 rounded-md px-1 font-medium text-slate-700 transition-colors focus-visible:outline-2 focus-visible:outline-blue-600 enabled:hover:bg-slate-100 dark:text-slate-200 dark:enabled:hover:bg-slate-800"
                        aria-label="Bulan berikutnya"
                        :disabled="!canGoForward"
                        @click="moveMonth(1)"
                    >
                        <span aria-hidden="true" class="text-lg leading-none"
                            >›</span
                        >
                    </button>
                </div>
                <div class="grid grid-cols-7 gap-1 text-center">
                    <span
                        v-for="day in weekdays"
                        :key="day"
                        class="py-2 text-xs text-slate-600 dark:text-slate-400"
                        >{{ day }}</span
                    >
                    <template v-for="(value, index) in cells" :key="index">
                        <span v-if="!value" aria-hidden="true"></span>
                        <button
                            v-else
                            type="button"
                            data-date
                            :data-selected="model === value ? '' : undefined"
                            :data-today="min === value ? '' : undefined"
                            :aria-label="dayFormat.format(date(value))"
                            :aria-pressed="model === value"
                            :disabled="
                                (min !== undefined && value < min) ||
                                (max !== undefined && value > max)
                            "
                            class="mx-auto grid aspect-square w-full max-w-10 place-items-center rounded-lg text-xs tabular-nums transition-colors focus-visible:outline-2 focus-visible:outline-blue-600 disabled:text-slate-500 sm:text-sm dark:disabled:text-slate-400"
                            :class="
                                model === value
                                    ? 'bg-blue-700 font-semibold text-white'
                                    : 'enabled:hover:bg-slate-100 dark:enabled:hover:bg-slate-800'
                            "
                            @click="select(value)"
                        >
                            {{ Number(value.slice(-2)) }}
                        </button>
                    </template>
                </div>
                <button
                    v-if="clearable && model"
                    type="button"
                    class="rounded-lg bg-blue-50 px-3 py-2 text-sm text-blue-800 hover:bg-blue-100 dark:bg-blue-900 dark:text-blue-100"
                    @click="select('')"
                >
                    Hapus tanggal
                </button>
            </div>
        </component>
    </div>
</template>
