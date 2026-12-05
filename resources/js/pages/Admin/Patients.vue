<script setup lang="ts">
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
    <ClinicLayout title="Daftar pasien">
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
                <table role="table" class="w-full">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th role="columnheader">Pasien</th>
                            <th role="columnheader">No. RM</th>
                            <th role="columnheader">NIK</th>
                            <th role="columnheader">WhatsApp</th>
                            <th role="columnheader">Kunjungan</th>
                            <th role="columnheader">Aksi</th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        <tr
                            role="row"
                            v-for="patient in patients.data"
                            :key="patient.id"
                        >
                            <td
                                role="cell"
                                data-label="Pasien"
                                class="font-medium"
                            >
                                <div class="table-cell-value">
                                    {{ patient.user.name }}
                                </div>
                            </td>
                            <td
                                role="cell"
                                data-label="No. RM"
                                class="font-mono text-xs"
                            >
                                <div class="table-cell-value">
                                    {{ patient.no_rm }}
                                </div>
                            </td>
                            <td role="cell" data-label="NIK" class="text-xs">
                                <div class="table-cell-value">
                                    {{ patient.nik }}
                                </div>
                            </td>
                            <td role="cell" data-label="WhatsApp">
                                <div class="table-cell-value">
                                    {{ patient.phone }}
                                </div>
                            </td>
                            <td role="cell" data-label="Kunjungan">
                                <div class="table-cell-value">
                                    {{ patient.reservations_count }}
                                </div>
                            </td>
                            <td role="cell" data-label="Aksi">
                                <div class="table-cell-value">
                                    <Link
                                        :href="show(patient.id)"
                                        class="inline-flex items-center gap-1.5 text-xs font-semibold whitespace-nowrap text-blue-700 hover:underline dark:text-blue-400"
                                        ><ClinicIcon name="eye" :size="15" />
                                        Lihat detail</Link
                                    >
                                </div>
                            </td>
                        </tr>
                        <tr role="row" v-if="!patients.data.length">
                            <td
                                role="cell"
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
