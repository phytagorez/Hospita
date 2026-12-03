<script setup lang="ts">
// halaman riwayat menampilkan kunjungan milik pasien yang sedang masuk.
// get /riwayat ditangani oleh reservationcontroller, yang memuat reservasi dan transaksi pasien.
// reservationtable dan paginationlinks menampilkan detail ringkas dan navigasi halaman.

import ClinicLayout from '@/layouts/ClinicLayout.vue';
import ReservationTable from '@/components/ReservationTable.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import type { Pagination, Reservation } from '@/types/clinic';
defineProps<{ reservations: Pagination<Reservation> }>();
</script>
<template>
    <ClinicLayout
        title="Riwayat kunjungan"
        description="Reservasi dan nota pembayaran Anda."
        ><ReservationTable :reservations="reservations.data" /><PaginationLinks
            :links="reservations.links"
    /></ClinicLayout>
</template>
