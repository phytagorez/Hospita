<script setup lang="ts">
// komponen ini menampilkan dokter, jam praktik, dan ketersediaan dari halaman jadwal.
// tombol buat janji membuka get /buat-janji dengan tanggal dan id jadwal. reservationcontroller menyiapkan formulir pemesanan.

import { Link, usePage } from '@inertiajs/vue3';
import PolyclinicIcon from '@/components/PolyclinicIcon.vue';
import { create } from '@/routes/reservations';
import { money, type Schedule } from '@/types/clinic';

defineProps<{
    schedules: Schedule[];
    date: string;
    hasActiveReservation?: boolean;
}>();
const page = usePage();
</script>

<template>
    <div
        class="grid auto-rows-fr gap-4 @min-[35rem]/content:grid-cols-2 @min-[55rem]/content:grid-cols-3 @min-[76rem]/content:grid-cols-4"
    >
        <article
            v-for="schedule in schedules"
            v-scroll-reveal
            :key="schedule.id"
            :class="[
                'card flex flex-col gap-4',
                !schedule.available && 'bg-slate-50 dark:bg-slate-900/70',
            ]"
        >
            <div
                class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2"
            >
                <div class="flex min-w-0 items-center gap-2.5">
                    <span class="polyclinic-icon size-9">
                        <PolyclinicIcon
                            :name="schedule.doctor.polyclinic.name"
                            :size="18"
                        />
                    </span>
                    <p
                        class="text-xs font-medium text-slate-700 dark:text-slate-300"
                    >
                        Poli {{ schedule.doctor.polyclinic.name }}
                    </p>
                </div>
                <span class="text-xs text-slate-600 dark:text-slate-400">
                    {{ schedule.doctor.polyclinic.room_location }}
                </span>
            </div>
            <div class="flex items-center gap-4">
                <img
                    v-if="schedule.doctor.photo"
                    :src="schedule.doctor.photo"
                    alt="Foto dokter"
                    class="size-12 shrink-0 rounded-xl object-cover"
                    referrerpolicy="no-referrer"
                />
                <div
                    v-else
                    aria-hidden="true"
                    class="grid size-12 shrink-0 place-items-center rounded-xl bg-slate-100 text-sm font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-200"
                >
                    {{
                        schedule.doctor.name
                            .replace(/^dr[g]?\.?\s*/, '')
                            .slice(0, 2)
                            .toUpperCase()
                    }}
                </div>
                <div>
                    <h3 class="font-semibold">{{ schedule.doctor.name }}</h3>
                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                        SIP {{ schedule.doctor.sip_number }}
                    </p>
                </div>
            </div>
            <dl
                class="flex flex-wrap justify-between gap-x-4 gap-y-3 border-y border-slate-200 py-3 text-sm dark:border-slate-800"
            >
                <div>
                    <dt class="text-xs text-slate-600 dark:text-slate-400">
                        Jam praktik
                    </dt>
                    <dd class="mt-1 font-medium tabular-nums">
                        {{ schedule.start_time.slice(0, 5) }}–{{
                            schedule.end_time.slice(0, 5)
                        }}
                        WIB
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-600 dark:text-slate-400">
                        Administrasi
                    </dt>
                    <dd class="mt-1 font-medium tabular-nums">
                        {{ money(schedule.doctor.polyclinic.base_admin_fee) }}
                    </dd>
                </div>
            </dl>
            <div
                class="mt-auto flex flex-wrap items-center justify-between gap-3"
            >
                <p
                    v-if="schedule.available"
                    class="text-xs font-medium text-slate-700 dark:text-slate-300"
                >
                    {{ schedule.remaining }} kuota tersisa
                </p>
                <p
                    v-else
                    class="text-xs font-medium text-slate-600 dark:text-slate-400"
                >
                    {{ schedule.unavailable_reason || 'Tidak tersedia' }}
                </p>
                <Link
                    v-if="
                        page.props.auth.user?.role === 'patient' &&
                        !hasActiveReservation &&
                        schedule.available &&
                        schedule.remaining
                    "
                    :href="create({ query: { schedule: schedule.id, date } })"
                    class="btn text-xs"
                    >Buat janji</Link
                >
            </div>
        </article>
        <div
            v-if="!schedules.length"
            class="card col-span-full py-12 text-center text-sm text-slate-500"
        >
            Belum ada jadwal untuk pilihan ini. Silakan pilih tanggal atau
            poliklinik lain.
        </div>
    </div>
</template>
