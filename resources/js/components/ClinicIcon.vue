<script setup lang="ts">
// komponen ini menyediakan ikon untuk menu dan aksi pada halaman klinik.
// halaman dan komponen memilih ikon melalui nama yang dikirim sebagai prop.

withDefaults(defineProps<{ name: string; size?: number }>(), { size: 20 });
const paths: Record<string, string> = {
    pulse: 'M2 12h5l3-7 4 14 3-7h5',
    clinical:
        'M9 4H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-3 M9 3a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3H9z M7 14h3l1.5-3 2 6 1.5-3h2',
    child: 'M9 11h.01 M15 11h.01 M9.5 15a3.5 3.5 0 0 0 5 0 M12 3a2.5 2.5 0 0 1 0 5 M4.2 9.8a8 8 0 0 1 15.6 0 2.3 2.3 0 0 1 0 4.4 8 8 0 0 1-15.6 0 2.3 2.3 0 0 1 0-4.4Z',
    tooth: 'M12 5c-2-1-3-2-5-2C4 3 3 5.5 3 8c0 3 1.5 5 2.3 7.5C6 18 6.5 21 8 21c1.3 0 1.5-2 2-4s1-3 2-3 1.5 1 2 3 .7 4 2 4c1.5 0 2-3 2.7-5.5C19.5 13 21 11 21 8c0-2.5-1-5-4-5-2 0-3 1-5 2Z M12 5l2 1',
    eye: 'M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0',
    search: 'M21 21l-5-5 M18 11a7 7 0 1 1-14 0 7 7 0 0 1 14 0',
    sidebar:
        'M9 4v16 M5 4h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z',
    grid: 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
    camera: 'M3 7h4l2-3h6l2 3h4v13H3z M15 13a3 3 0 1 1-6 0 3 3 0 0 1 6 0',
    calendar:
        'M8 2v4 M16 2v4 M3 10h18 M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2 M8 14h2 M14 14h2 M8 18h2',
    users: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M16 3a4 4 0 0 1 0 8 M22 21v-2a4 4 0 0 0-3-3.87 M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0',
    doctor: 'M6 3v5a4 4 0 0 0 8 0V3 M4 3h4 M12 3h4 M10 12v3a5 5 0 0 0 10 0v-2 M22 10a2 2 0 1 1-4 0 2 2 0 0 1 4 0',
    clock: 'M12 8v4l3 2 M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0',
    chart: 'M3 3v18h18 M7 14l4-5 4 3 6-8',
    wallet: 'M21 8H5a2 2 0 0 1 0-4h13v4 M3 6v13a2 2 0 0 0 2 2h16V8 M21 12h-5v5h5',
    ticket: 'M3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v3a2 2 0 0 0 0 4v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-3a2 2 0 0 0 0-4z M15 5v3 M15 11v2 M15 16v3',
    check: 'M20 6 9 17l-5-5',
    shield: 'M12 3 3 7v5c0 5 9 10 9 10s9-5 9-10V7z M8 12l3 3 5-6',
    heart: 'M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8',
    pin: 'M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0 M15 10a3 3 0 1 1-6 0 3 3 0 0 1 6 0',
    logout: 'M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4 M16 17l5-5-5-5 M21 12H9',
    menu: 'M4 6h16 M4 12h16 M4 18h16',
    close: 'M6 6l12 12 M18 6 6 18',
    user: 'M20 21v-2a7 7 0 0 0-14 0v2 M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0',
    plus: 'M12 4v16 M4 12h16',
};
</script>

<template>
    <svg
        :width="size"
        :height="size"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.7"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
        class="shrink-0"
    >
        <path :d="paths[name] || paths.heart" />
    </svg>
</template>
