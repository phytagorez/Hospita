<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import StatusBadge from '@/components/StatusBadge.vue';
import { show, receipt } from '@/routes/reservations';
import { dateLabel, queueLabel, type Reservation } from '@/types/clinic';
const page = usePage();
defineProps<{
    reservations: Reservation[];
    showPatient?: boolean;
    visitHistory?: boolean;
}>();
</script>
<template>
    <div
        class="table-wrap"
        role="region"
        tabindex="0"
        aria-label="Daftar reservasi"
    >
        <table role="table" class="w-full">
            <thead role="rowgroup">
                <tr role="row">
                    <th role="columnheader" scope="col">Tiket / tanggal</th>
                    <th role="columnheader" v-if="showPatient" scope="col">
                        Pasien
                    </th>
                    <th role="columnheader" scope="col">Dokter & poli</th>
                    <th role="columnheader" scope="col">Antrean</th>
                    <th role="columnheader" scope="col">Status</th>
                    <th role="columnheader" scope="col">Nota</th>
                    <th role="columnheader" scope="col">Tindakan</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
                <tr role="row" v-for="item in reservations" :key="item.id">
                    <th
                        role="rowheader"
                        data-label="Tiket / tanggal"
                        scope="row"
                        class="border-t border-slate-100 py-4 text-sm font-normal tracking-normal normal-case dark:border-slate-800"
                    >
                        <div class="table-cell-value">
                            <Link
                                :href="show(item.id)"
                                class="font-mono text-xs font-semibold text-blue-700 dark:text-blue-400"
                                >{{
                                    page.props.auth.user?.role === 'admin'
                                        ? 'Arsip #' + item.id
                                        : item.booking_code
                                }}</Link
                            ><small class="mt-1 block text-xs text-slate-400">{{
                                dateLabel(item.reservation_date)
                            }}</small>
                            <small
                                v-if="visitHistory && item.appointment_time"
                                class="mt-1 block text-xs text-slate-500 dark:text-slate-400"
                            >
                                {{ item.appointment_time.slice(0, 5) }} WIB
                            </small>
                        </div>
                    </th>
                    <td role="cell" data-label="Pasien" v-if="showPatient">
                        <div class="table-cell-value">
                            {{ item.patient.user.name }}
                        </div>
                    </td>
                    <td role="cell" data-label="Dokter &amp; poli">
                        <div class="table-cell-value">
                            {{ item.schedule.doctor.name
                            }}<small class="mt-1 block text-xs text-slate-400"
                                >Poli {{ item.schedule.doctor.polyclinic.name
                                }}<template v-if="!visitHistory">
                                    ·
                                    {{
                                        (
                                            item.appointment_time ??
                                            item.schedule.start_time
                                        ).slice(0, 5)
                                    }}
                                    WIB</template
                                ></small
                            >
                        </div>
                    </td>
                    <td
                        role="cell"
                        data-label="Antrean"
                        class="font-mono text-lg"
                    >
                        <div class="table-cell-value">
                            {{ queueLabel(item.queue_number) }}
                        </div>
                    </td>
                    <td role="cell" data-label="Status">
                        <div class="table-cell-value">
                            <StatusBadge :status="item.status" />
                        </div>
                    </td>
                    <td role="cell" data-label="Nota">
                        <div class="table-cell-value">
                            <a
                                v-if="item.transaction"
                                :href="receipt.url(item.id)"
                                class="inline-flex min-h-9 items-center text-xs font-semibold text-blue-700 hover:underline dark:text-blue-400"
                            >
                                Lihat nota
                            </a>
                            <span
                                v-else
                                class="text-xs text-slate-500 dark:text-slate-400"
                            >
                                Belum tersedia
                            </span>
                        </div>
                    </td>
                    <td role="cell" data-label="Tindakan">
                        <div class="table-cell-value">
                            <Link
                                :href="show(item.id)"
                                class="inline-flex min-h-9 items-center rounded-lg bg-blue-50 px-3 text-xs font-semibold text-blue-800 hover:bg-blue-100 focus-visible:outline-2 focus-visible:outline-blue-600 dark:bg-blue-400/15 dark:text-blue-200 dark:hover:bg-blue-400/25"
                            >
                                Detail
                            </Link>
                        </div>
                    </td>
                </tr>
                <tr role="row" v-if="!reservations.length">
                    <td
                        role="cell"
                        :colspan="showPatient ? 7 : 6"
                        class="py-12 text-center text-slate-400"
                    >
                        Belum ada kunjungan untuk ditampilkan.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
