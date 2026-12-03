<script setup lang="ts">
// komponen ini memilih ikon berdasarkan nama poli pada beranda, master data, dashboard, dan kartu jadwal.

import { computed } from 'vue';
import ClinicIcon from '@/components/ClinicIcon.vue';

const props = withDefaults(defineProps<{ name: string; size?: number }>(), {
    size: 20,
});

const icon = computed(() => {
    const name = props.name.toLowerCase();

    if (/\b(anak|pediatri|pediatrics)\b/.test(name)) return 'child';
    if (/\b(gigi|dental|ortodonti)\b/.test(name)) return 'tooth';
    if (/\b(mata|oftalmologi)\b/.test(name)) return 'eye';
    if (/\b(jantung|kardiologi)\b/.test(name)) return 'heart';
    if (/\b(penyakit\s+dalam|interna|internis)\b/.test(name)) return 'clinical';

    return 'doctor';
});
</script>

<template>
    <ClinicIcon :name="icon" :size="size" />
</template>
