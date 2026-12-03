<script setup lang="ts">
// halaman tiket menampilkan kode booking, nomor antrean, status, dan informasi kunjungan pasien.
// get /reservasi/{reservation} memuat tiket. akhiran /qr mengambil kode qr dan akhiran /nota membuka nota pembayaran.
// delete /reservasi/{reservation} meminta pembatalan lewat reservationcontroller dan bookingservice.

import { Link, useForm, usePoll } from '@inertiajs/vue3';
import { confirmAction } from '@/lib/alerts';
import ClinicLayout from '@/layouts/ClinicLayout.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { destroy, qr, receipt } from '@/routes/reservations';
import { dateLabel, queueLabel, type Reservation } from '@/types/clinic';
defineProps<{
    reservation: Reservation;
    estimate: string | null;
    canCancel: boolean;
}>();
const form = useForm({});
usePoll(10000, { only: ['reservation', 'estimate', 'canCancel'] });
async function cancel(id: number) {
    if (
        await confirmAction(
            'Batalkan reservasi?',
            'Kuota sesi akan tersedia bagi pasien lain.',
            'Batalkan reservasi',
        )
    ) {
        form.delete(destroy(id).url);
    }
}
function print() {
    window.print();
}
</script>
<template>
    <ClinicLayout
        title="Tiket reservasi"
        :description="
            reservation.status === 'booked'
                ? 'Tunjukkan kode QR kepada petugas pada jam kunjungan.'
                : 'Lihat status dan rincian kunjungan Anda.'
        "
    >
        <article
            v-if="reservation.status === 'cancelled'"
            class="card mx-auto max-w-3xl"
        >
            <StatusBadge status="cancelled" />
            <h2 class="mt-4 text-xl font-semibold">Reservasi dibatalkan</h2>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                Tiket ini sudah tidak berlaku untuk check-in.
            </p>
            <p class="mt-4 text-sm font-medium">
                {{ reservation.schedule.doctor.name }} · Poli
                {{ reservation.schedule.doctor.polyclinic.name }}
            </p>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ dateLabel(reservation.reservation_date) }} ·
                {{
                    (
                        reservation.appointment_time ??
                        reservation.schedule.start_time
                    ).slice(0, 5)
                }}
                WIB
            </p>
        </article>
        <article
            v-else
            class="mx-auto max-w-3xl overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
        >
            <header
                class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 bg-slate-50 p-[clamp(1rem,3cqi,1.75rem)] dark:border-slate-800 dark:bg-slate-800/60"
            >
                <div>
                    <p class="section-kicker">Hospia</p>
                    <h2 class="mt-3 text-xl font-semibold">
                        {{ reservation.patient.user.name }}
                    </h2>
                    <p
                        class="mt-2 text-xs break-all text-slate-600 dark:text-slate-300"
                    >
                        {{ reservation.patient.no_rm }}
                    </p>
                </div>
                <StatusBadge :status="reservation.status" />
            </header>
            <div
                class="grid gap-6 p-[clamp(1rem,3cqi,1.75rem)] @min-[36rem]/content:grid-cols-2"
            >
                <div>
                    <p class="section-kicker">Nomor antrean</p>
                    <p
                        class="mt-2 text-6xl font-semibold text-blue-800 tabular-nums dark:text-blue-300"
                    >
                        {{ queueLabel(reservation.queue_number) }}
                    </p>
                    <h3 class="mt-5 text-lg font-semibold">
                        {{ reservation.schedule.doctor.name }}
                    </h3>
                    <p class="mt-2 text-sm text-slate-500">
                        Poli {{ reservation.schedule.doctor.polyclinic.name }} ·
                        {{
                            reservation.schedule.doctor.polyclinic.room_location
                        }}
                    </p>
                    <p class="mt-5 text-sm">
                        {{ dateLabel(reservation.reservation_date) }}<br /><span
                            class="mt-1 inline-block text-slate-500"
                            >{{ reservation.schedule.start_time.slice(0, 5) }} –
                            {{ reservation.schedule.end_time.slice(0, 5) }}
                            WIB</span
                        >
                    </p>
                    <p
                        v-if="reservation.appointment_time"
                        class="mt-3 text-sm text-blue-800 dark:text-blue-300"
                    >
                        Jam janji
                        <strong
                            >{{
                                reservation.appointment_time.slice(0, 5)
                            }}
                            WIB</strong
                        >
                    </p>
                    <p
                        v-else-if="estimate"
                        class="mt-5 text-xs leading-6 text-slate-500"
                    >
                        Estimasi panggil: <strong>{{ estimate }} WIB</strong
                        ><br />Waktu dapat berubah sesuai durasi pemeriksaan.
                    </p>
                </div>
                <div
                    class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-slate-200 p-5 dark:border-slate-700"
                >
                    <img
                        v-if="reservation.status === 'booked'"
                        :src="qr.url(reservation.id)"
                        alt="QR kode booking untuk check-in"
                        width="192"
                        height="192"
                        class="rounded-xl bg-white"
                    />
                    <p
                        class="mt-4 font-mono text-sm font-semibold tracking-widest"
                    >
                        {{ reservation.booking_code }}
                    </p>
                    <p
                        class="mt-2 text-center text-xs leading-5 text-slate-400"
                    >
                        {{
                            reservation.status === 'booked'
                                ? 'Tunjukkan QR kepada petugas resepsionis untuk check-in.'
                                : 'Simpan kode booking sebagai referensi kunjungan.'
                        }}
                    </p>
                </div>
            </div>
            <div
                class="border-t border-slate-100 px-7 py-5 text-sm dark:border-slate-800"
            >
                <p class="text-xs text-slate-400">Keluhan awal</p>
                <p class="mt-2 whitespace-pre-wrap">
                    {{ reservation.complaint }}
                </p>
            </div>
            <div
                class="flex flex-wrap gap-3 border-t border-slate-100 p-7 dark:border-slate-800 print:hidden"
            >
                <button class="btn-secondary" @click="print">
                    Cetak / simpan tiket PDF</button
                ><Link
                    v-if="reservation.transaction"
                    :href="receipt(reservation.id)"
                    class="btn"
                    >Lihat nota pembayaran</Link
                ><button
                    v-if="canCancel"
                    class="rounded-xl border border-rose-200 px-4 py-2.5 text-sm text-rose-700"
                    :disabled="form.processing"
                    @click="cancel(reservation.id)"
                >
                    Batalkan reservasi
                </button>
            </div>
        </article>
    </ClinicLayout>
</template>
