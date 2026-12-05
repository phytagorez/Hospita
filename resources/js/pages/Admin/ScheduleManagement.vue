<script setup lang="ts">
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import ClinicIcon from '@/components/ClinicIcon.vue';
import DatePicker from '@/components/DatePicker.vue';
import { confirmAction } from '@/lib/alerts';
import RequiredMark from '@/components/RequiredMark.vue';
import ClinicLayout from '@/layouts/ClinicLayout.vue';
import {
    schedules as practice,
    store,
    update,
    destroy,
} from '@/routes/admin/master';
import { days, type Doctor, type Schedule } from '@/types/clinic';
const props = defineProps<{
    doctors: Doctor[];
    schedules: Schedule[];
    today: string;
    selectedDate: string;
    selectedDay: number;
}>();
const showForm = ref(false);
const loadingDate = ref(false);

function changeDate(date: string) {
    if (date === props.selectedDate) return;

    router.get(
        practice.url(),
        { date },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => {
                loadingDate.value = true;
            },
            onFinish: () => {
                loadingDate.value = false;
            },
        },
    );
}
const editing = ref<number | null>(null);
const form = useForm({
    doctor_id: '' as number | string,
    day_of_week: props.selectedDay,
    start_time: '08:00',
    end_time: '12:00',
    max_quota: 20,
    is_active: true,
    closed_date: '',
});
function closeForm() {
    form.resetAndClearErrors();
    editing.value = null;
    showForm.value = false;
}

function addSession() {
    form.resetAndClearErrors();
    form.day_of_week = props.selectedDay;
    showForm.value = true;
}

function edit(item: Schedule) {
    form.clearErrors();
    editing.value = item.id;
    showForm.value = true;
    Object.assign(form, {
        doctor_id: item.doctor_id,
        day_of_week: item.day_of_week,
        start_time: item.start_time.slice(0, 5),
        end_time: item.end_time.slice(0, 5),
        max_quota: item.max_quota,
        is_active: item.is_active,
        closed_date: item.closed_date ?? '',
    });
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
function submit() {
    const savedDay = form.day_of_week;
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            closeForm();
            if (savedDay !== props.selectedDay) {
                const date = new Date(props.selectedDate + 'T00:00:00Z');
                const daysAhead = (savedDay - props.selectedDay + 7) % 7;
                date.setUTCDate(date.getUTCDate() + daysAhead);
                changeDate(date.toISOString().slice(0, 10));
            }
        },
    };
    if (editing.value)
        form.put(
            update({ entity: 'schedules', id: editing.value }).url,
            options,
        );
    else form.post(store('schedules').url, options);
}
async function remove(id: number) {
    if (
        await confirmAction(
            'Hapus sesi praktik?',
            'Sesi dengan riwayat reservasi harus dinonaktifkan.',
            'Hapus sesi',
        )
    )
        router.delete(destroy({ entity: 'schedules', id }).url, {
            preserveScroll: true,
        });
}
</script>
<template>
    <ClinicLayout title="Jadwal praktik & kuota">
        <section class="card space-y-4" :aria-busy="loadingDate">
            <form
                v-if="showForm"
                class="flex flex-col gap-5"
                @submit.prevent="submit"
            >
                <h2 class="text-lg font-semibold">
                    {{ editing ? 'Edit sesi praktik' : 'Tambah sesi praktik' }}
                </h2>
                <div
                    class="grid gap-5 @min-[29rem]/content:grid-cols-2 @min-[56rem]/content:grid-cols-4"
                >
                    <label class="field"
                        ><span>Dokter <RequiredMark /></span
                        ><select v-model="form.doctor_id" required>
                            <option value="" disabled>Pilih dokter</option>
                            <option
                                v-for="doctor in doctors"
                                :key="doctor.id"
                                :value="doctor.id"
                            >
                                {{ doctor.name }}
                            </option>
                        </select></label
                    ><label class="field"
                        ><span>Hari praktik rutin <RequiredMark /></span
                        ><select v-model="form.day_of_week" required>
                            <option
                                v-for="(day, i) in days"
                                :key="day"
                                :value="i"
                            >
                                {{ day }}
                            </option>
                        </select></label
                    ><label class="field"
                        ><span>Jam mulai (WIB) <RequiredMark /></span
                        ><input
                            v-model="form.start_time"
                            type="time"
                            required /></label
                    ><label class="field"
                        ><span>Jam selesai (WIB) <RequiredMark /></span
                        ><input
                            v-model="form.end_time"
                            type="time"
                            required /></label
                    ><label class="field"
                        ><span>Kuota per sesi <RequiredMark /></span
                        ><input
                            v-model="form.max_quota"
                            type="number"
                            min="1"
                            max="200"
                            required
                    /></label>
                    <DatePicker
                        v-model="form.closed_date"
                        label="Tanggal tutup (opsional)"
                        :min="today"
                        clearable
                    />
                    <label class="flex items-center gap-2 self-end py-3 text-sm"
                        ><input
                            v-model="form.is_active"
                            type="checkbox"
                            class="size-4 accent-blue-700"
                        />
                        Jadwal aktif</label
                    >
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Penutupan sesi tidak membatalkan reservasi yang sudah masuk.
                    Hubungi pasien terdampak untuk penjadwalan ulang.
                </p>
                <div
                    class="grid grid-cols-2 gap-2 @min-[29rem]/content:flex @min-[29rem]/content:justify-end"
                >
                    <button
                        type="button"
                        class="btn-secondary"
                        :disabled="form.processing"
                        @click="closeForm"
                    >
                        Batal
                    </button>
                    <button class="btn" :disabled="form.processing">
                        Simpan sesi
                    </button>
                </div>
            </form>
            <template v-else>
                <div
                    class="grid items-end gap-3 @min-[29rem]/content:grid-cols-[minmax(0,16rem)_auto] @min-[29rem]/content:justify-between"
                >
                    <DatePicker
                        :model-value="selectedDate"
                        label="Tanggal praktik"
                        @update:model-value="changeDate"
                    />
                    <button
                        class="btn min-h-11"
                        type="button"
                        :disabled="loadingDate"
                        @click="addSession"
                    >
                        <ClinicIcon name="plus" :size="18" />
                        Tambah sesi
                    </button>
                </div>
                <div
                    class="table-wrap"
                    role="region"
                    tabindex="0"
                    aria-label="Daftar sesi praktik"
                >
                    <table role="table" class="w-full">
                        <thead role="rowgroup">
                            <tr role="row">
                                <th role="columnheader">Dokter / poli</th>
                                <th role="columnheader">Hari & sesi</th>
                                <th role="columnheader">Kuota</th>
                                <th role="columnheader">Status</th>
                                <th role="columnheader">Aksi</th>
                            </tr>
                        </thead>
                        <tbody role="rowgroup">
                            <tr
                                role="row"
                                v-for="item in schedules"
                                :key="item.id"
                            >
                                <td role="cell" data-label="Dokter / poli">
                                    <div class="table-cell-value">
                                        {{ item.doctor.name }}
                                        <p class="mt-1 text-xs text-slate-400">
                                            {{ item.doctor.polyclinic.name }}
                                        </p>
                                    </div>
                                </td>
                                <td role="cell" data-label="Hari &amp; sesi">
                                    <div class="table-cell-value">
                                        {{ days[item.day_of_week] }}
                                        <p class="mt-1 text-xs text-slate-400">
                                            {{ item.start_time.slice(0, 5) }} –
                                            {{ item.end_time.slice(0, 5) }}
                                        </p>
                                    </div>
                                </td>
                                <td role="cell" data-label="Kuota">
                                    <div class="table-cell-value">
                                        {{ item.max_quota }} pasien
                                    </div>
                                </td>
                                <td role="cell" data-label="Status">
                                    <div class="table-cell-value">
                                        <span
                                            v-if="
                                                item.closed_date ===
                                                selectedDate
                                            "
                                            class="text-rose-700 dark:text-rose-300"
                                        >
                                            Tutup
                                        </span>
                                        <span
                                            v-else
                                            :class="
                                                item.is_active
                                                    ? 'text-blue-700 dark:text-blue-400'
                                                    : 'text-slate-400'
                                            "
                                            >{{
                                                item.is_active
                                                    ? 'Aktif'
                                                    : 'Nonaktif'
                                            }}</span
                                        >
                                        <p
                                            v-if="
                                                item.closed_date &&
                                                item.closed_date !==
                                                    selectedDate
                                            "
                                            class="mt-1 text-xs text-rose-500"
                                        >
                                            Tutup {{ item.closed_date }}
                                        </p>
                                    </div>
                                </td>
                                <td role="cell" data-label="Aksi">
                                    <div class="table-cell-value">
                                        <div
                                            class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs"
                                        >
                                            <button
                                                type="button"
                                                class="min-h-10 text-blue-700 hover:underline dark:text-blue-400"
                                                @click="edit(item)"
                                            >
                                                Edit</button
                                            ><button
                                                type="button"
                                                class="min-h-10 text-rose-700 hover:underline dark:text-rose-300"
                                                @click="remove(item.id)"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <tr role="row" v-if="!schedules.length">
                                <td
                                    role="cell"
                                    colspan="5"
                                    class="py-12 text-center text-slate-400"
                                >
                                    Belum ada sesi praktik pada hari
                                    {{ days[selectedDay] }}.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
        </section>
    </ClinicLayout>
</template>
