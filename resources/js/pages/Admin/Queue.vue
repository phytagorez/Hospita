<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, useForm, usePoll } from '@inertiajs/vue3';
import { show as viewReservation } from '@/routes/reservations';
import ClinicIcon from '@/components/ClinicIcon.vue';
import WalkInForm from '@/components/WalkInForm.vue';
import ClinicLayout from '@/layouts/ClinicLayout.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { update } from '@/routes/admin/queue';
import { useQrScanner } from '@/lib/useQrScanner';
import { queueLabel, type Reservation, type Schedule } from '@/types/clinic';
const props = defineProps<{
    reservations: Reservation[];
    schedules: Schedule[];
    today: string;
}>();
const statusForm = useForm({ status: '' });
const showWalk = ref(false);
const searchInput = ref<HTMLInputElement>();
const { scannerMessage, scanning, startingCamera, video, scan, stopScan } =
    useQrScanner(matchReservation);
const search = ref('');
const state = ref('');
const visibleReservations = computed(() => {
    const query = search.value.trim().toLocaleLowerCase('id-ID');

    return props.reservations.filter(
        (item) =>
            (!state.value || item.status === state.value) &&
            (!query ||
                [
                    item.patient.user.name,
                    item.booking_code,
                    item.schedule.doctor.name,
                    item.schedule.doctor.polyclinic.name,
                ].some((name) =>
                    name.toLocaleLowerCase('id-ID').includes(query),
                )),
    );
});
const counts = computed(() => ({
    total: props.reservations.length,
    examining: props.reservations.filter((r) => r.status === 'examining')
        .length,
    booked: props.reservations.filter((r) => r.status === 'booked').length,
    waiting: props.reservations.filter((r) => r.status === 'waiting').length,
    completed: props.reservations.filter((r) => r.status === 'completed')
        .length,
}));
const summary = computed(() => [
    { title: 'Total antrean', value: counts.value.total },
    { title: 'Menunggu check-in', value: counts.value.booked },
    { title: 'Menunggu giliran', value: counts.value.waiting },
    {
        title: 'Sedang diperiksa',
        value: counts.value.examining,
    },
    { title: 'Selesai', value: counts.value.completed },
]);
function matchReservation(code: string): string {
    const reservation = props.reservations.find(
        ({ booking_code }) => booking_code === code,
    );
    if (!reservation || reservation.status !== 'booked') {
        return 'QR tidak cocok dengan reservasi hari ini yang menunggu check-in.';
    }
    state.value = '';
    search.value = code;
    searchInput.value?.focus();

    return (
        reservation.action_block ||
        'Tiket ditemukan. Cocokkan nama pasien, lalu tekan Check-in pada baris antrean.'
    );
}

function changeStatus(id: number, status: string) {
    statusForm.status = status;
    statusForm.patch(update(id).url, {
        preserveScroll: true,
        onSuccess: () => {
            scannerMessage.value = '';
        },
    });
}
usePoll(10000, { only: ['reservations', 'schedules'] });
</script>
<template>
    <ClinicLayout title="Meja antrean & check-in">
        <dl
            class="card mb-5 grid grid-cols-2 gap-x-4 gap-y-4 @min-[24rem]/content:grid-cols-3 @min-[50rem]/content:grid-cols-5"
            aria-label="Ringkasan antrean"
        >
            <div v-for="item in summary" :key="item.title" class="min-w-0">
                <dt
                    class="text-xs font-medium text-slate-600 dark:text-slate-300"
                >
                    {{ item.title }}
                </dt>
                <dd class="mt-1 text-2xl font-semibold tabular-nums">
                    {{ item.value.toLocaleString('id-ID') }}
                </dd>
            </div>
        </dl>
        <section class="card mb-4 space-y-4" aria-labelledby="queue-list-title">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 id="queue-list-title" class="text-lg font-semibold">
                        Daftar antrean
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ visibleReservations.length }} dari
                        {{ reservations.length }} antrean
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <button
                        type="button"
                        class="btn-secondary !size-11 !p-0"
                        :disabled="startingCamera"
                        :aria-expanded="scanning"
                        :aria-label="
                            scanning
                                ? 'Tutup kamera'
                                : 'Pindai QR dengan kamera'
                        "
                        :title="
                            scanning
                                ? 'Tutup kamera'
                                : 'Pindai QR dengan kamera'
                        "
                        @click="scanning ? stopScan() : scan()"
                    >
                        <ClinicIcon
                            :name="scanning ? 'close' : 'camera'"
                            :size="19"
                        />
                    </button>
                    <button
                        type="button"
                        class="btn !size-11 !p-0"
                        :aria-expanded="showWalk"
                        :aria-label="
                            showWalk
                                ? 'Tutup formulir walk-in'
                                : 'Tambah pasien walk-in'
                        "
                        :title="
                            showWalk
                                ? 'Tutup formulir walk-in'
                                : 'Tambah pasien walk-in'
                        "
                        @click="showWalk = !showWalk"
                    >
                        <ClinicIcon
                            :name="showWalk ? 'close' : 'plus'"
                            :size="19"
                        />
                    </button>
                </div>
            </div>
            <div
                class="grid gap-2 @min-[29rem]/content:grid-cols-[minmax(0,1fr)_minmax(0,12rem)]"
            >
                <div class="relative min-w-0">
                    <ClinicIcon
                        name="search"
                        :size="17"
                        class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-slate-500"
                    />
                    <input
                        ref="searchInput"
                        v-model="search"
                        type="search"
                        aria-label="Cari pasien, kode booking, dokter, atau poli"
                        placeholder="Cari pasien atau kode booking"
                        class="w-full !pl-9"
                    />
                </div>
                <select
                    v-model="state"
                    class="min-w-0"
                    aria-label="Filter status antrean"
                >
                    <option value="">Semua status</option>
                    <option value="no_show">Tidak hadir</option>
                    <option value="booked">Dipesan</option>
                    <option value="waiting">Menunggu</option>
                    <option value="examining">Diperiksa</option>
                    <option value="skipped">Dilewati</option>
                    <option value="completed">Selesai</option>
                    <option value="cancelled">Dibatalkan</option>
                </select>
            </div>
        </section>
        <video
            v-show="scanning"
            ref="video"
            muted
            playsinline
            class="mb-4 aspect-video w-64 max-w-full rounded-xl bg-black object-cover"
        ></video>
        <p
            v-if="scannerMessage"
            role="status"
            class="mb-4 text-sm text-slate-600 dark:text-slate-300"
        >
            {{ scannerMessage }}
        </p>
        <WalkInForm
            v-show="showWalk"
            :schedules="schedules"
            :today="today"
            @registered="showWalk = false"
        />
        <div
            v-scroll-reveal
            class="table-wrap queue-table"
            role="region"
            tabindex="0"
            aria-label="Daftar antrean"
        >
            <table role="table" class="w-full">
                <thead role="rowgroup">
                    <tr role="row">
                        <th role="columnheader">Nomor antrean</th>
                        <th role="columnheader">Pasien</th>
                        <th role="columnheader">Sesi dokter</th>
                        <th role="columnheader" class="!text-center">
                            Jenis / status
                        </th>
                        <th role="columnheader">Aksi antrean</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    <tr
                        role="row"
                        v-for="item in visibleReservations"
                        :key="item.id"
                    >
                        <td
                            role="cell"
                            data-label="Nomor antrean"
                            class="font-mono text-xl font-semibold whitespace-nowrap text-blue-700 dark:text-blue-400"
                        >
                            <div class="table-cell-value">
                                {{ queueLabel(item.queue_number) }}
                            </div>
                        </td>
                        <td role="cell" data-label="Pasien">
                            <div class="table-cell-value">
                                <strong class="font-medium">{{
                                    item.patient.user.name
                                }}</strong>
                                <p
                                    class="mt-1 font-mono text-xs text-slate-600 dark:text-slate-300"
                                >
                                    {{ item.booking_code }}
                                </p>
                                <Link
                                    :href="viewReservation(item.id)"
                                    class="mt-1 block text-xs font-semibold text-blue-700 hover:underline dark:text-blue-300"
                                >
                                    Lihat arsip
                                </Link>
                            </div>
                        </td>
                        <td role="cell" data-label="Sesi dokter">
                            <div class="table-cell-value">
                                {{ item.schedule.doctor.name }}
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ item.schedule.doctor.polyclinic.name }} ·
                                    {{
                                        (
                                            item.appointment_time ??
                                            item.schedule.start_time
                                        ).slice(0, 5)
                                    }}
                                    WIB
                                </p>
                            </div>
                        </td>
                        <td
                            role="cell"
                            data-label="Jenis / status"
                            class="text-center"
                        >
                            <div class="table-cell-value">
                                <StatusBadge :status="item.status" />
                                <p class="mt-2 text-xs text-slate-400">
                                    {{
                                        item.booking_type === 'online'
                                            ? 'Online'
                                            : 'Walk-in'
                                    }}
                                </p>
                            </div>
                        </td>
                        <td role="cell" data-label="Aksi antrean">
                            <div class="table-cell-value">
                                <div class="flex flex-wrap gap-2">
                                    <button
                                        v-if="item.status === 'booked'"
                                        class="btn-secondary text-xs"
                                        :disabled="
                                            statusForm.processing ||
                                            !!item.action_block
                                        "
                                        @click="
                                            changeStatus(item.id, 'waiting')
                                        "
                                    >
                                        Check-in</button
                                    ><button
                                        v-if="item.status === 'waiting'"
                                        class="btn text-xs"
                                        :disabled="statusForm.processing"
                                        @click="
                                            changeStatus(item.id, 'examining')
                                        "
                                    >
                                        Panggil</button
                                    ><button
                                        v-if="item.status === 'waiting'"
                                        class="btn-secondary text-xs"
                                        :disabled="statusForm.processing"
                                        @click="
                                            changeStatus(item.id, 'skipped')
                                        "
                                    >
                                        Lewati</button
                                    ><button
                                        v-if="item.status === 'examining'"
                                        class="btn text-xs"
                                        :disabled="
                                            statusForm.processing ||
                                            !!item.action_block
                                        "
                                        @click="
                                            changeStatus(item.id, 'completed')
                                        "
                                    >
                                        Selesai</button
                                    ><button
                                        v-if="item.status === 'skipped'"
                                        class="btn-secondary text-xs"
                                        :disabled="statusForm.processing"
                                        @click="
                                            changeStatus(item.id, 'waiting')
                                        "
                                    >
                                        Antrekan kembali
                                    </button>
                                </div>
                                <p
                                    v-if="item.action_block"
                                    class="mt-2 max-w-52 text-xs text-slate-600 dark:text-slate-300"
                                >
                                    {{ item.action_block }}
                                </p>
                            </div>
                        </td>
                    </tr>
                    <tr role="row" v-if="!visibleReservations.length">
                        <td
                            role="cell"
                            colspan="5"
                            class="py-12 text-center text-slate-400"
                        >
                            {{
                                search.trim() || state
                                    ? 'Tidak ada antrean yang cocok dengan filter.'
                                    : 'Belum ada antrean hari ini.'
                            }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </ClinicLayout>
</template>
