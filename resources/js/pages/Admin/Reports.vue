<script setup lang="ts">
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import DatePicker from '@/components/DatePicker.vue';
import ClinicLayout from '@/layouts/ClinicLayout.vue';
import ReservationTable from '@/components/ReservationTable.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { reports } from '@/routes/admin';
import {
    money,
    type Polyclinic,
    type Pagination,
    type Reservation,
} from '@/types/clinic';
const props = defineProps<{
    reservations: Pagination<Reservation>;
    summary: {
        name: string;
        visits: number;
        completed: number;
        revenue: number;
    }[];
    polyclinics: Polyclinic[];
    doctorSummary: {
        name: string;
        polyclinic: string;
        visits: number;
        completed: number;
        revenue: number;
    }[];
    filters: { from: string; to: string; polyclinic: number | string };
}>();
const filters = reactive({ ...props.filters });
</script>
<template>
    <ClinicLayout title="Laporan kunjungan & pendapatan">
        <form
            class="card mb-7 flex flex-wrap items-end gap-4"
            @submit.prevent="
                router.get(reports().url, filters, { preserveState: true })
            "
        >
            <DatePicker
                v-model="filters.from"
                label="Dari tanggal"
                :max="filters.to"
                class="flex-[1_1_10rem]"
            />
            <DatePicker
                v-model="filters.to"
                label="Sampai tanggal"
                :min="filters.from"
                class="flex-[1_1_10rem]"
            />
            <label class="field flex-[1_1_10rem]"
                >Poliklinik<select v-model="filters.polyclinic">
                    <option value="">Semua poli</option>
                    <option
                        v-for="poli in polyclinics"
                        :key="poli.id"
                        :value="poli.id"
                    >
                        {{ poli.name }}
                    </option>
                </select></label
            ><button class="btn">Tampilkan</button>
        </form>
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <p class="text-sm text-slate-500">
                {{ reservations.total }} kunjungan · Total
                <strong class="text-slate-800 dark:text-white">{{
                    money(summary.reduce((sum, item) => sum + item.revenue, 0))
                }}</strong>
            </p>
            <div v-if="reservations.total > 0" class="flex flex-wrap gap-3">
                <a
                    :href="
                        reports.url({
                            query: { ...props.filters, format: 'pdf' },
                        })
                    "
                    class="btn-secondary text-xs"
                >
                    Unduh PDF</a
                ><a
                    :href="
                        reports.url({
                            query: { ...props.filters, format: 'xlsx' },
                        })
                    "
                    class="btn-secondary text-xs"
                >
                    Unduh Excel</a
                >
            </div>
            <p v-else class="text-sm text-slate-500">
                Tidak ada data untuk diunduh pada filter ini.
            </p>
        </div>
        <div
            v-if="summary.length"
            class="mb-8 grid gap-4 @min-[26rem]/content:grid-cols-2 @min-[53rem]/content:grid-cols-4"
        >
            <article v-for="item in summary" :key="item.name" class="card">
                <p class="section-kicker">Poli {{ item.name }}</p>
                <p class="mt-4 text-3xl font-semibold">
                    {{ item.visits }}
                    <span class="text-xs font-normal text-slate-400"
                        >kunjungan</span
                    >
                </p>
                <p class="mt-3 text-xs text-slate-500">
                    {{ item.completed }} selesai · {{ money(item.revenue) }}
                </p>
            </article>
        </div>
        <section v-if="doctorSummary.length" class="mb-8">
            <h2 class="mb-4 text-lg font-semibold">Rekapitulasi per dokter</h2>
            <div
                class="table-wrap"
                role="region"
                tabindex="0"
                aria-label="Tabel laporan"
            >
                <table role="table" class="w-full">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th role="columnheader">Dokter / poli</th>
                            <th role="columnheader">Kunjungan</th>
                            <th role="columnheader">Selesai</th>
                            <th role="columnheader">Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        <tr
                            role="row"
                            v-for="doctor in doctorSummary"
                            :key="doctor.name"
                        >
                            <td role="cell" data-label="Dokter / poli">
                                <div class="table-cell-value">
                                    {{ doctor.name }}
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ doctor.polyclinic }}
                                    </p>
                                </div>
                            </td>
                            <td role="cell" data-label="Kunjungan">
                                <div class="table-cell-value">
                                    {{ doctor.visits }}
                                </div>
                            </td>
                            <td role="cell" data-label="Selesai">
                                <div class="table-cell-value">
                                    {{ doctor.completed }}
                                </div>
                            </td>
                            <td role="cell" data-label="Pendapatan">
                                <div class="table-cell-value">
                                    {{ money(doctor.revenue) }}
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
        <ReservationTable
            :reservations="reservations.data"
            show-patient
        /><PaginationLinks :links="reservations.links" />
    </ClinicLayout>
</template>
