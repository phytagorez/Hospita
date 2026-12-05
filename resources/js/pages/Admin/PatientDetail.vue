<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';
import ClinicIcon from '@/components/ClinicIcon.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import RequiredMark from '@/components/RequiredMark.vue';
import ReservationTable from '@/components/ReservationTable.vue';
import ClinicLayout from '@/layouts/ClinicLayout.vue';
import { update } from '@/routes/admin/patients';
import {
    dateLabel,
    type Patient,
    type Pagination,
    type Reservation,
} from '@/types/clinic';

const props = defineProps<{
    patient: Patient;
    reservations: Pagination<Reservation>;
}>();

function patientFields(patient: Patient) {
    return {
        name: patient.user.name,
        no_rm: patient.no_rm,
        nik: patient.nik,
        birth_date: patient.birth_date,
        gender: patient.gender,
        blood_type:
            patient.blood_type === 'unknown' ? '' : (patient.blood_type ?? ''),
        phone: patient.phone,
        address: patient.address,
    };
}

const genderOptions = [
    { value: 'male', label: 'Laki-laki' },
    { value: 'female', label: 'Perempuan' },
];
const fields = [
    { key: 'name', label: 'Nama lengkap', attrs: { maxlength: 150 } },
    { key: 'no_rm', label: 'Nomor rekam medis', attrs: { maxlength: 100 } },
    {
        key: 'nik',
        label: 'NIK',
        attrs: { inputmode: 'numeric', pattern: '[0-9]{16}', maxlength: 16 },
    },
    { key: 'birth_date', label: 'Tanggal lahir', attrs: { type: 'date' } },
    { key: 'gender', label: 'Jenis kelamin', options: genderOptions },
    {
        key: 'blood_type',
        label: 'Golongan darah',
        options: [
            { value: '', label: 'Belum diketahui' },
            ...['A', 'B', 'AB', 'O'].map((value) => ({ value, label: value })),
        ],
    },
    {
        key: 'phone',
        label: 'Nomor HP / WhatsApp',
        attrs: { type: 'tel', maxlength: 16, pattern: '\\+?[0-9]{9,15}' },
    },
    { key: 'address', label: 'Alamat lengkap' },
] as const;

const editing = ref(false);
const editButton = ref<HTMLButtonElement>();
let original = patientFields(props.patient);
const form = useForm(original);

async function editPatient() {
    original = patientFields(props.patient);
    form.defaults(original).reset().clearErrors();
    editing.value = true;
    await nextTick();
    document.getElementById('patient-name')?.focus();
}

async function closeEditor() {
    editing.value = false;
    await nextTick();
    editButton.value?.focus();
}

function savePatient() {
    if (!form.isDirty || form.processing) return;

    form.transform((data) =>
        Object.fromEntries(
            fields
                .filter(({ key }) => data[key] !== original[key])
                .map(({ key }) => [key, data[key]]),
        ),
    ).patch(update(props.patient.id).url, {
        preserveScroll: true,
        onSuccess: closeEditor,
    });
}
</script>

<template>
    <ClinicLayout title="Detail pasien">
        <section class="card mb-5" aria-labelledby="patient-card-title">
            <div class="mb-4 flex min-h-11 items-center justify-between gap-3">
                <h2
                    id="patient-card-title"
                    class="text-lg font-semibold break-words"
                >
                    {{ editing ? 'Edit data pasien' : patient.user.name }}
                </h2>
                <button
                    v-if="!editing"
                    ref="editButton"
                    type="button"
                    class="btn-secondary size-11 shrink-0 p-0"
                    aria-label="Edit data pasien"
                    title="Edit data pasien"
                    @click="editPatient"
                >
                    <ClinicIcon name="pencil" :size="17" />
                </button>
            </div>

            <form v-if="editing" @submit.prevent="savePatient">
                <fieldset
                    class="grid gap-4 @min-[36rem]/content:grid-cols-2"
                    :disabled="form.processing"
                >
                    <div
                        v-for="field in fields"
                        :key="field.key"
                        class="field"
                        :class="{ 'col-span-full': field.key === 'address' }"
                    >
                        <label :for="`patient-${field.key}`">
                            {{ field.label }}
                            <RequiredMark v-if="field.key !== 'blood_type'" />
                        </label>
                        <select
                            v-if="'options' in field"
                            :id="`patient-${field.key}`"
                            v-model="form[field.key]"
                            :required="field.key === 'gender'"
                            :aria-invalid="Boolean(form.errors[field.key])"
                            :aria-describedby="
                                form.errors[field.key]
                                    ? `patient-${field.key}-error`
                                    : undefined
                            "
                        >
                            <option
                                v-for="option in field.options"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                        <textarea
                            v-else-if="field.key === 'address'"
                            :id="`patient-${field.key}`"
                            v-model.trim="form[field.key]"
                            rows="3"
                            minlength="5"
                            maxlength="1000"
                            required
                            :aria-invalid="Boolean(form.errors[field.key])"
                            :aria-describedby="
                                form.errors[field.key]
                                    ? `patient-${field.key}-error`
                                    : undefined
                            "
                        ></textarea>
                        <input
                            v-else
                            :id="`patient-${field.key}`"
                            v-model.trim="form[field.key]"
                            v-bind="field.attrs"
                            required
                            :aria-invalid="Boolean(form.errors[field.key])"
                            :aria-describedby="
                                form.errors[field.key]
                                    ? `patient-${field.key}-error`
                                    : undefined
                            "
                        />
                        <p
                            v-if="form.errors[field.key]"
                            :id="`patient-${field.key}-error`"
                            class="text-sm text-rose-700 dark:text-rose-300"
                            role="alert"
                        >
                            {{ form.errors[field.key] }}
                        </p>
                    </div>
                    <div
                        class="col-span-full grid grid-cols-2 gap-2 sm:flex sm:justify-end"
                    >
                        <button
                            type="button"
                            class="btn-secondary"
                            @click="closeEditor"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="btn"
                            :disabled="!form.isDirty"
                        >
                            {{ form.processing ? 'Menyimpan…' : 'Simpan' }}
                        </button>
                    </div>
                </fieldset>
            </form>

            <dl
                v-else
                class="grid gap-4 text-sm @min-[27rem]/content:grid-cols-2 @min-[55rem]/content:grid-cols-3"
            >
                <div>
                    <dt class="section-kicker">Nomor rekam medis</dt>
                    <dd class="mt-2 font-mono break-all">
                        {{ patient.no_rm }}
                    </dd>
                </div>
                <div>
                    <dt class="section-kicker">Identitas</dt>
                    <dd class="mt-2">
                        {{ patient.nik }}
                        <div
                            class="mt-1 text-xs text-slate-500 dark:text-slate-400"
                        >
                            {{ dateLabel(patient.birth_date) }} ·
                            {{
                                genderOptions.find(
                                    ({ value }) => value === patient.gender,
                                )?.label
                            }}
                        </div>
                        <div
                            class="mt-1 text-xs text-slate-500 dark:text-slate-400"
                        >
                            Golongan darah
                            {{
                                patient.blood_type &&
                                patient.blood_type !== 'unknown'
                                    ? patient.blood_type
                                    : 'belum diketahui'
                            }}
                        </div>
                    </dd>
                </div>
                <div>
                    <dt class="section-kicker">Kontak</dt>
                    <dd class="mt-2">
                        {{ patient.phone }}
                        <div
                            class="mt-1 text-xs break-words text-slate-500 dark:text-slate-400"
                        >
                            {{ patient.address }}
                        </div>
                    </dd>
                </div>
            </dl>
        </section>
        <h2 class="mb-5 text-lg font-semibold">Riwayat kunjungan</h2>
        <ReservationTable :reservations="reservations.data" />
        <PaginationLinks :links="reservations.links" />
    </ClinicLayout>
</template>
