<script setup lang="ts">
// halaman detail pasien menampilkan profil dan riwayat kunjungan pasien yang dipilih admin.
// get /admin/pasien/{patient} ditangani oleh patientcontroller melalui model patientprofile.
// reservationtable menampilkan riwayat, sedangkan paginationlinks memuat halaman berikutnya.

import ClinicLayout from '@/layouts/ClinicLayout.vue';
import ReservationTable from '@/components/ReservationTable.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import {
    dateLabel,
    type Patient,
    type Pagination,
    type Reservation,
} from '@/types/clinic';
defineProps<{ patient: Patient; reservations: Pagination<Reservation> }>();
</script>
<template>
    <ClinicLayout
        title="Detail pasien"
        description="Identitas dan riwayat kunjungan."
        ><div
            class="card mb-5 grid gap-4 text-sm @min-[27rem]/content:grid-cols-2 @min-[55rem]/content:grid-cols-3"
        >
            <h2 class="col-span-full text-lg font-semibold">
                {{ patient.user.name }}
            </h2>
            <div>
                <p class="section-kicker">Nomor rekam medis</p>
                <p class="mt-2 font-mono break-all">{{ patient.no_rm }}</p>
            </div>
            <div>
                <p class="section-kicker">Identitas</p>
                <p class="mt-2">
                    {{ patient.nik }}<br /><span class="text-xs text-slate-500"
                        >{{ dateLabel(patient.birth_date) }} ·
                        {{
                            patient.gender === 'male'
                                ? 'Laki-laki'
                                : 'Perempuan'
                        }}</span
                    >
                </p>
            </div>
            <div>
                <p class="section-kicker">Kontak</p>
                <p class="mt-2">
                    {{ patient.phone }}<br /><span
                        class="text-xs text-slate-500"
                        >{{ patient.address }}</span
                    >
                </p>
            </div>
        </div>
        <h2 class="mb-5 text-lg font-semibold">Riwayat kunjungan</h2>
        <ReservationTable :reservations="reservations.data" /><PaginationLinks
            :links="reservations.links"
    /></ClinicLayout>
</template>
