<script setup lang="ts">
// halaman jadwal dokter menampilkan sesi praktik dan sisa kuota menurut tanggal dan poliklinik.
// get /jadwal mengirim filter ke cliniccontroller, yang menyiapkan jadwal melalui model doctorschedule.
// datepicker mengatur pilihan tanggal dan schedulecards menampilkan hasil yang diterima dari server.

import { reactive, ref, watch } from 'vue';
import { Link, router, usePoll } from '@inertiajs/vue3';
import ClinicLayout from '@/layouts/ClinicLayout.vue';
import DatePicker from '@/components/DatePicker.vue';
import ScheduleCards from '@/components/ScheduleCards.vue';
import { schedules as explore } from '@/routes';
import type { Polyclinic, Schedule } from '@/types/clinic';
import { show } from '@/routes/reservations';
const props = defineProps<{
    polyclinics: Polyclinic[];
    schedules: Schedule[];
    filters: { date: string; polyclinic: number | string };
    today: string;
    maxDate: string;
    activeReservation: {
        id: number;
        booking_code: string;
        reservation_date: string;
    } | null;
}>();
const loading = ref(false);
const filters = reactive({ ...props.filters });
watch(
    () => props.filters,
    (value) => Object.assign(filters, value),
);
function search() {
    router.get(explore().url, filters, {
        preserveState: true,
        preserveScroll: true,
        onStart: () => {
            loading.value = true;
        },
        onError: () => {
            Object.assign(filters, props.filters);
        },
        onFinish: () => {
            loading.value = false;
        },
    });
}
watch(
    () => filters.date,
    (date) => {
        if (date !== props.filters.date) search();
    },
);
usePoll(15000, { only: ['schedules', 'activeReservation'] });
</script>
<template>
    <ClinicLayout
        title="Jadwal dokter"
        description="Cari jadwal dokter hingga 7 hari ke depan."
    >
        <aside
            v-if="activeReservation"
            role="status"
            class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-950 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100"
        >
            <div>
                <h2 class="font-semibold">Anda punya janji aktif</h2>
                <p class="mt-1 text-sm">
                    Selesaikan atau batalkan janji
                    {{ activeReservation.booking_code }} untuk membuat janji
                    baru.
                </p>
            </div>
            <Link
                :href="show(activeReservation.id)"
                class="btn-secondary shrink-0"
                >Lihat janji saya</Link
            >
        </aside>
        <section
            class="card mb-4 flex flex-wrap items-end gap-3"
            aria-label="Filter jadwal dokter"
        >
            <DatePicker
                v-model="filters.date"
                label="Tanggal kunjungan"
                :min="today"
                :max="maxDate"
                class="min-w-0 flex-[1_1_12rem]"
            />
            <label class="field min-w-0 flex-[1_1_12rem]"
                >Poliklinik<select
                    v-model="filters.polyclinic"
                    @change="search"
                >
                    <option value="">Semua poliklinik</option>
                    <option
                        v-for="poli in polyclinics"
                        :key="poli.id"
                        :value="poli.id"
                    >
                        {{ poli.name }}
                    </option>
                </select></label
            >
        </section>
        <p
            v-if="!loading"
            class="mb-4 text-sm text-slate-600 dark:text-slate-400"
        >
            {{ schedules.length }} sesi ditemukan
        </p>
        <p v-if="loading" role="status" class="card text-sm text-slate-500">
            Memuat jadwal dokter…
        </p>
        <ScheduleCards
            v-else
            :schedules="schedules"
            :date="props.filters.date"
            :has-active-reservation="Boolean(activeReservation)"
        />
    </ClinicLayout>
</template>
