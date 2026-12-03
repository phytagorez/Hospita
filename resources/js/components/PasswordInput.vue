<script setup lang="ts">
// komponen ini dipakai pada halaman masuk, daftar akun, dan atur ulang kata sandi.
// tombol mata hanya mengubah tampilan isian. pengiriman formulir tetap diatur oleh halaman pemanggil.

import { ref } from 'vue';

defineOptions({ inheritAttrs: false });
const props = withDefaults(defineProps<{ id: string; fieldName?: string }>(), {
    fieldName: 'kata sandi',
});
const password = defineModel<string>({ required: true });
const visible = ref(false);
</script>

<template>
    <div class="relative">
        <input
            v-bind="$attrs"
            :id="props.id"
            v-model="password"
            :type="visible ? 'text' : 'password'"
            class="pr-14"
        />
        <button
            type="button"
            class="absolute inset-y-0 right-1 flex w-12 items-center justify-center rounded-lg text-slate-600 hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-blue-600 dark:text-slate-300 dark:hover:text-blue-300"
            :aria-label="`${visible ? 'Sembunyikan' : 'Tampilkan'} ${props.fieldName}`"
            :aria-controls="props.id"
            @click="visible = !visible"
        >
            <svg
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                aria-hidden="true"
                class="size-5"
            >
                <path
                    d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"
                />
                <circle cx="12" cy="12" r="3" />
                <path v-if="visible" d="m3 3 18 18" />
            </svg>
        </button>
    </div>
</template>

<style scoped>
input::-ms-reveal {
    display: none;
}
</style>
