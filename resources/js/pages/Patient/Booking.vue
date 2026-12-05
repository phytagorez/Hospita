<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { router, useForm, usePoll } from '@inertiajs/vue3';
import DatePicker from '@/components/DatePicker.vue';
import RequiredMark from '@/components/RequiredMark.vue';
import ClinicLayout from '@/layouts/ClinicLayout.vue';
import { create, store } from '@/routes/reservations';
import { dateLabel, money, type Schedule } from '@/types/clinic';

const props = defineProps<{
    scheduleId: number;
    requestedScheduleUnavailable: boolean;
    date: string;
    schedules: Schedule[];
    sessionsEnded: boolean;
    today: string;
    maxDate: string;
}>();

const form = useForm({
    schedule_id: 0,
    appointment_time: '',
    reservation_date: props.date,
    complaint: '',
});
const loading = ref(false);
function initialSessionId(): number | '' {
    if (props.requestedScheduleUnavailable) return '';
    if (props.scheduleId) {
        return props.schedules.some(({ id }) => id === props.scheduleId)
            ? props.scheduleId
            : '';
    }

    return props.schedules.length === 1 ? props.schedules[0].id : '';
}

const sessionId = ref<number | ''>(initialSessionId());
const session = computed(() =>
    props.schedules.find(({ id }) => id === sessionId.value),
);
const slots = computed(() => session.value?.available_slots ?? []);
const selected = computed(() => {
    const currentSession = session.value;
    const time = form.appointment_time;

    return currentSession &&
        currentSession.id === form.schedule_id &&
        slots.value.includes(time)
        ? { session: currentSession, time }
        : undefined;
});

function clearSlot() {
    form.schedule_id = 0;
    form.appointment_time = '';
}

watch(
    () =>
        [
            props.date,
            props.scheduleId,
            props.requestedScheduleUnavailable,
        ] as const,
    ([date]) => {
        form.reservation_date = date;
        clearSlot();
        sessionId.value = initialSessionId();
    },
);
watch(selected, (slot) => {
    if (!slot) clearSlot();
});
watch(session, (availableSession) => {
    if (!availableSession) sessionId.value = '';
});

function changeDate(date: string) {
    form.reservation_date = date;
    clearSlot();
    form.clearErrors('schedule_id', 'appointment_time', 'reservation_date');
    router.get(
        create.url(),
        { date },
        {
            preserveState: true,
            preserveScroll: true,
            onStart: () => {
                loading.value = true;
            },
            onError: () => {
                form.reservation_date = props.date;
            },
            onFinish: () => {
                loading.value = false;
            },
        },
    );
}

const poll = usePoll(
    15000,
    { only: ['schedules', 'sessionsEnded'] },
    { autoStart: false },
);
onMounted(poll.start);
watch(
    () => loading.value || form.processing,
    (busy) => {
        if (busy) poll.stop();
        else poll.start();
    },
);

function submit() {
    if (
        loading.value ||
        props.date !== form.reservation_date ||
        !selected.value
    )
        return;

    form.post(store().url, {
        onError: (errors) => {
            if (errors.schedule_id || errors.appointment_time) {
                clearSlot();
                router.reload({ only: ['schedules'] });
            }
        },
    });
}
</script>

<template>
    <ClinicLayout
        title="Buat janji"
        description="Pilih tanggal, dokter, dan jam kunjungan."
    >
        <form class="space-y-5" @submit.prevent="submit">
            <section
                class="card grid items-start gap-6 @min-[48rem]/content:grid-cols-[minmax(16rem,0.85fr)_minmax(0,1.15fr)]"
            >
                <DatePicker
                    :model-value="form.reservation_date"
                    label="Tanggal kunjungan"
                    required
                    :min="today"
                    :max="maxDate"
                    inline
                    @update:model-value="changeDate"
                />
                <div class="min-w-0 space-y-5">
                    <label class="field">
                        <span>Sesi praktik <RequiredMark /></span>
                        <select
                            v-model="sessionId"
                            :disabled="loading || !schedules.length"
                            required
                            @change="clearSlot"
                        >
                            <option value="" disabled>
                                Pilih dokter dan sesi
                            </option>
                            <option
                                v-for="item in schedules"
                                :key="item.id"
                                :value="item.id"
                            >
                                {{ item.doctor.name }} ·
                                {{ item.doctor.polyclinic.name }} ·
                                {{ item.start_time.slice(0, 5) }}–{{
                                    item.end_time.slice(0, 5)
                                }}
                                WIB
                            </option>
                        </select>
                    </label>
                    <fieldset class="min-w-0" :aria-busy="loading">
                        <legend class="mb-2 text-sm font-semibold">
                            Jam kunjungan (WIB) <RequiredMark />
                        </legend>
                        <p
                            v-if="loading"
                            role="status"
                            class="text-sm text-slate-600 dark:text-slate-300"
                        >
                            Memuat jadwal.
                        </p>
                        <p
                            v-else-if="!schedules.length"
                            class="text-sm text-slate-600 dark:text-slate-300"
                        >
                            {{
                                sessionsEnded
                                    ? 'Sesi sudah berakhir. Pilih tanggal lain.'
                                    : 'Tidak ada dokter yang tersedia. Pilih tanggal lain.'
                            }}
                        </p>
                        <p
                            v-else-if="!session"
                            class="text-sm text-slate-600 dark:text-slate-300"
                        >
                            {{
                                requestedScheduleUnavailable
                                    ? 'Sesi yang dipilih sudah tidak tersedia. Pilih sesi lain.'
                                    : 'Pilih sesi praktik untuk melihat jam yang tersedia.'
                            }}
                        </p>
                        <p
                            v-else-if="!slots.length"
                            class="text-sm text-slate-600 dark:text-slate-300"
                        >
                            Semua jam pada sesi ini sudah terisi. Pilih sesi
                            atau tanggal lain.
                        </p>
                        <div
                            v-else
                            class="grid max-h-52 grid-cols-[repeat(auto-fill,minmax(4.5rem,1fr))] gap-2 overflow-y-auto p-1"
                        >
                            <label
                                v-for="time in slots"
                                :key="time"
                                class="grid min-h-11 cursor-pointer place-items-center rounded-lg border border-slate-200 text-sm font-medium text-slate-800 tabular-nums transition-colors hover:border-slate-400 has-[:checked]:border-blue-700 has-[:checked]:bg-blue-700 has-[:checked]:text-white has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-blue-600 dark:border-slate-700 dark:text-slate-100"
                            >
                                <input
                                    type="radio"
                                    name="appointment"
                                    class="sr-only"
                                    :checked="selected?.time === time"
                                    required
                                    @change="
                                        form.schedule_id = session?.id ?? 0;
                                        form.appointment_time = time;
                                    "
                                />
                                {{ time }}
                            </label>
                        </div>
                    </fieldset>
                </div>
            </section>
            <section v-if="selected" class="card flex flex-col gap-4">
                <h2 class="text-base font-semibold">Ringkasan kunjungan</h2>
                <div
                    class="flex flex-wrap items-start justify-between gap-4 rounded-lg bg-slate-50 p-4 dark:bg-slate-800/60"
                >
                    <div>
                        <p class="text-sm font-semibold">
                            {{ selected.session.doctor.name }}
                        </p>
                        <p
                            class="mt-1 text-sm text-slate-600 dark:text-slate-300"
                        >
                            {{ dateLabel(form.reservation_date) }} ·
                            {{ selected.time }} WIB ·
                            {{
                                selected.session.doctor.polyclinic.room_location
                            }}
                        </p>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-300">
                        Biaya administrasi
                        <strong
                            class="mt-1 block text-sm font-semibold text-slate-900 tabular-nums dark:text-slate-100"
                            >{{
                                money(
                                    selected.session.doctor.polyclinic
                                        .base_admin_fee,
                                )
                            }}</strong
                        >
                    </p>
                </div>
                <label class="field">
                    <span>Keluhan awal <RequiredMark /></span>
                    <textarea
                        v-model="form.complaint"
                        rows="3"
                        minlength="5"
                        maxlength="2000"
                        required
                        placeholder="Jelaskan keluhan Anda."
                    />
                </label>
                <button
                    class="btn self-start"
                    :disabled="form.processing || loading"
                >
                    {{
                        form.processing ? 'Menyimpan…' : 'Konfirmasi reservasi'
                    }}
                </button>
            </section>
        </form>
    </ClinicLayout>
</template>
