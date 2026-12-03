<script setup lang="ts">
// halaman data pasien menampilkan daftar, pencarian, dan tautan ke detail pasien.
// get /admin/pasien mengirim kata pencarian ke patientcontroller, lalu hasilnya dibaca dari model patientprofile.
// paginationlinks mempertahankan akses ke halaman hasil lainnya.

import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import ClinicIcon from '@/components/ClinicIcon.vue';
import ClinicLayout from '@/layouts/ClinicLayout.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { index, show } from '@/routes/admin/patients';
import type { Patient, Pagination } from '@/types/clinic';
const props = defineProps<{ patients: Pagination<Patient>; search: string }>();
const search = ref(props.search);
</script>
<template>
    <ClinicLayout
        title="Daftar pasien"
        description="Cari berdasarkan nama, NIK, atau nomor rekam medis."
    >
        <section
            class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
            aria-label="Data pasien"
        >
            <div
                class="flex flex-wrap items-center justify-between gap-3 p-4 sm:p-5"
            >
                <p
                    class="text-sm font-medium text-slate-600 dark:text-slate-300"
                >
                    {{ patients.total }} pasien ditemukan
                </p>
                <form
                    class="flex w-full flex-wrap gap-2 sm:w-auto sm:flex-nowrap"
                    @submit.prevent="
                        router.get(
                            index().url,
                            { search },
                            { preserveState: true },
                        )
                    "
                >
                    <label class="relative min-w-0 flex-1 sm:w-64">
                        <ClinicIcon
                            name="search"
                            :size="17"
                            class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-slate-500" />
                        <input
                            v-model="search"
                            type="search"
                            class="pl-9"
                            aria-label="Cari pasien"
                            placeholder="Cari No. RM, NIK, atau nama..."
                            maxlength="100" /></label
                    ><button class="btn shrink-0">Cari</button>
                </form>
            </div>
            <div
                class="table-wrap rounded-none border-0 border-y"
                role="region"
                tabindex="0"
                aria-label="Daftar pasien"
            >
                <table class="w-full">
                    <thead>
                        <tr>
                            <th>Pasien</th>
                            <th>No. RM</th>
                            <th>NIK</th>
                            <th>WhatsApp</th>
                            <th>Kunjungan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="patient in patients.data" :key="patient.id">
                            <td class="font-medium">{{ patient.user.name }}</td>
                            <td class="font-mono text-xs">
                                {{ patient.no_rm }}
                            </td>
                            <td class="text-xs">{{ patient.nik }}</td>
                            <td>{{ patient.phone }}</td>
                            <td>{{ patient.reservations_count }}</td>
                            <td>
                                <Link
                                    :href="show(patient.id)"
                                    class="inline-flex items-center gap-1.5 text-xs font-semibold whitespace-nowrap text-blue-700 hover:underline dark:text-blue-400"
                                    ><ClinicIcon name="eye" :size="15" /> Lihat
                                    detail</Link
                                >
                            </td>
                        </tr>
                        <tr v-if="!patients.data.length">
                            <td
                                colspan="6"
                                class="py-12 text-center text-slate-400"
                            >
                                Tidak ada pasien yang cocok.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="px-4 pb-4 sm:px-5">
                <PaginationLinks :links="patients.links" />
            </div>
        </section>
    </ClinicLayout>
</template>
