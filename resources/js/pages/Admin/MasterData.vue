<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { confirmAction } from '@/lib/alerts';
import ClinicIcon from '@/components/ClinicIcon.vue';
import RequiredMark from '@/components/RequiredMark.vue';
import ClinicLayout from '@/layouts/ClinicLayout.vue';
import PolyclinicIcon from '@/components/PolyclinicIcon.vue';
import { store, update, destroy } from '@/routes/admin/master';
import { money, type Polyclinic, type Doctor } from '@/types/clinic';
const props = defineProps<{ polyclinics: Polyclinic[]; doctors: Doctor[] }>();
const tabs = [
    { id: 'polyclinics', label: 'Poliklinik' },
    { id: 'doctors', label: 'Dokter' },
] as const;
const activeTab = ref<(typeof tabs)[number]['id']>('polyclinics');
const search = reactive({ polyclinics: '', doctors: '' });

function matchesSearch(query: string, values: string[]): boolean {
    const term = query.trim().toLocaleLowerCase('id-ID');

    return (
        !term ||
        values.some((value) => value.toLocaleLowerCase('id-ID').includes(term))
    );
}

const visiblePolyclinics = computed(() =>
    props.polyclinics.filter((item) =>
        matchesSearch(search.polyclinics, [
            item.name,
            item.code,
            item.room_location,
        ]),
    ),
);
const visibleDoctors = computed(() =>
    props.doctors.filter((item) =>
        matchesSearch(search.doctors, [
            item.name,
            doctorLicenseNumber(item.sip_number),
            item.polyclinic.name,
        ]),
    ),
);

const poliId = ref<number | null>(null);
const doctorId = ref<number | null>(null);
const showPoli = ref(false);
const showDoctor = ref(false);
const poli = useForm({
    name: '',
    code: '',
    room_location: '',
    base_admin_fee: 25000,
    is_active: true,
});
const doctor = useForm({
    name: '',
    sip_number: '',
    polyclinic_id: '' as number | string,
    photo: '',
    is_active: true,
});
function editPoli(item: Polyclinic) {
    showPoli.value = true;
    poliId.value = item.id;
    Object.assign(poli, {
        name: item.name,
        code: item.code,
        room_location: item.room_location,
        base_admin_fee: item.base_admin_fee,
        is_active: item.is_active,
    });
}
function doctorLicenseNumber(value: string): string {
    const number = value.trim();

    return /(?:^|[-_\s])(?:demo|dummy|contoh|sample|test)(?:$|[-_\s])/i.test(
        number,
    )
        ? ''
        : number;
}

function editDoctor(item: Doctor) {
    showDoctor.value = true;
    doctorId.value = item.id;
    Object.assign(doctor, {
        name: item.name,
        sip_number: doctorLicenseNumber(item.sip_number),
        polyclinic_id: item.polyclinic_id,
        photo: item.photo ?? '',
        is_active: item.is_active,
    });
}
function closePoli() {
    poli.resetAndClearErrors();
    poliId.value = null;
    showPoli.value = false;
}
function closeDoctor() {
    doctor.resetAndClearErrors();
    doctorId.value = null;
    showDoctor.value = false;
}
function savePoli() {
    const options = {
        preserveScroll: true,
        onSuccess: closePoli,
    };
    if (poliId.value)
        poli.put(
            update({ entity: 'polyclinics', id: poliId.value }).url,
            options,
        );
    else poli.post(store('polyclinics').url, options);
}
function saveDoctor() {
    const options = {
        preserveScroll: true,
        onSuccess: closeDoctor,
    };
    if (doctorId.value)
        doctor.put(
            update({ entity: 'doctors', id: doctorId.value }).url,
            options,
        );
    else doctor.post(store('doctors').url, options);
}
async function remove(entity: string, id: number) {
    if (
        await confirmAction(
            'Hapus data ini?',
            'Data yang masih digunakan harus dinonaktifkan.',
            'Hapus data',
        )
    )
        router.delete(destroy({ entity, id }).url, { preserveScroll: true });
}
</script>
<template>
    <ClinicLayout title="Poliklinik & dokter">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div
                class="flex flex-wrap gap-2"
                role="group"
                aria-label="Jenis data"
            >
                <button
                    v-for="tab in tabs"
                    :key="tab.id"
                    type="button"
                    :class="activeTab === tab.id ? 'btn' : 'btn-secondary'"
                    :aria-pressed="activeTab === tab.id"
                    :aria-controls="tab.id"
                    @click="activeTab = tab.id"
                >
                    {{ tab.label }}
                </button>
            </div>
            <label class="relative w-full sm:w-72">
                <ClinicIcon
                    name="search"
                    :size="17"
                    class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-slate-500"
                />
                <input
                    v-model="search[activeTab]"
                    type="search"
                    class="pl-9"
                    :aria-label="
                        activeTab === 'polyclinics'
                            ? 'Cari poliklinik'
                            : 'Cari dokter'
                    "
                    :placeholder="
                        activeTab === 'polyclinics'
                            ? 'Cari nama, kode, atau ruangan'
                            : 'Cari nama dokter, SIP, atau poli'
                    "
                    :aria-controls="activeTab"
                />
            </label>
        </div>
        <section
            v-show="activeTab === 'polyclinics'"
            id="polyclinics"
            class="card overflow-hidden !p-0"
            aria-labelledby="poli-list-title"
            v-scroll-reveal
        >
            <header
                class="flex flex-wrap items-center justify-between gap-3 p-4 sm:px-5"
            >
                <h2 id="poli-list-title" class="text-base font-semibold">
                    Daftar poliklinik
                </h2>
                <button
                    v-if="!showPoli"
                    type="button"
                    class="btn"
                    @click="showPoli = true"
                >
                    Tambah poliklinik
                </button>
            </header>
            <form
                v-if="showPoli"
                class="mx-4 mb-4 grid gap-4 rounded-lg border border-slate-200 bg-slate-50 p-4 sm:mx-5 md:grid-cols-2 dark:border-slate-700 dark:bg-slate-800/50"
                @submit.prevent="savePoli"
            >
                <h2 class="text-base font-semibold md:col-span-2">
                    {{ poliId ? 'Edit poliklinik' : 'Tambah poliklinik' }}
                </h2>
                <label class="field"
                    ><span>Nama poli <RequiredMark /></span
                    ><input
                        v-model="poli.name"
                        v-focus
                        required
                        maxlength="100"
                /></label>
                <div class="clinic-grid gap-4 [--clinic-column-min:7rem]">
                    <label class="field"
                        ><span>Kode <RequiredMark /></span
                        ><input
                            v-model="poli.code"
                            required
                            maxlength="10" /></label
                    ><label class="field"
                        ><span>Ruang <RequiredMark /></span
                        ><input
                            v-model="poli.room_location"
                            required
                            maxlength="100"
                    /></label>
                </div>
                <label class="field"
                    ><span>Tarif administrasi (Rp) <RequiredMark /></span
                    ><input
                        v-model="poli.base_admin_fee"
                        type="number"
                        min="0"
                        max="10000000"
                        required /></label
                ><label class="flex items-center gap-2 text-sm"
                    ><input
                        v-model="poli.is_active"
                        type="checkbox"
                        class="size-4 accent-blue-700"
                    />
                    Aktif menerima pasien</label
                >
                <div class="flex gap-2 md:col-span-2">
                    <button class="btn" :disabled="poli.processing">
                        Simpan</button
                    ><button
                        type="button"
                        class="btn-secondary"
                        @click="closePoli"
                    >
                        Batal
                    </button>
                </div>
            </form>
            <div
                class="table-wrap rounded-none border-x-0 border-b-0"
                role="region"
                tabindex="0"
                aria-label="Daftar poliklinik"
            >
                <table role="table" class="w-full">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th role="columnheader">Poliklinik</th>
                            <th role="columnheader">Ruang / tarif</th>
                            <th role="columnheader">Aksi</th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        <tr
                            role="row"
                            v-for="item in visiblePolyclinics"
                            :key="item.id"
                        >
                            <td role="cell" data-label="Poliklinik">
                                <div class="table-cell-value">
                                    <div class="flex items-center gap-3">
                                        <span class="polyclinic-icon size-9">
                                            <PolyclinicIcon
                                                :name="item.name"
                                                :size="18"
                                            />
                                        </span>
                                        <div>
                                            <strong class="font-semibold">{{
                                                item.name
                                            }}</strong>
                                            <p
                                                class="mt-1 text-xs text-slate-500 dark:text-slate-400"
                                            >
                                                {{ item.code }} &middot;
                                                {{
                                                    item.is_active
                                                        ? 'Aktif'
                                                        : 'Nonaktif'
                                                }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td role="cell" data-label="Ruang / tarif">
                                <div class="table-cell-value">
                                    {{ item.room_location }}
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ money(item.base_admin_fee) }}
                                    </p>
                                </div>
                            </td>
                            <td role="cell" data-label="Aksi">
                                <div class="table-cell-value">
                                    <div
                                        class="flex flex-wrap gap-x-3 gap-y-2 text-xs font-medium"
                                    >
                                        <button
                                            class="text-blue-700 dark:text-blue-400"
                                            @click="editPoli(item)"
                                        >
                                            Edit</button
                                        ><button
                                            class="text-rose-600"
                                            @click="
                                                remove('polyclinics', item.id)
                                            "
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <tr role="row" v-if="!visiblePolyclinics.length">
                            <td
                                role="cell"
                                colspan="3"
                                class="py-8 text-center text-slate-400"
                            >
                                {{
                                    search.polyclinics.trim()
                                        ? 'Tidak ada poliklinik yang cocok.'
                                        : 'Belum ada poliklinik.'
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
        <section
            class="card overflow-hidden !p-0"
            v-show="activeTab === 'doctors'"
            id="doctors"
            aria-labelledby="doctor-list-title"
            v-scroll-reveal
        >
            <header
                class="flex flex-wrap items-center justify-between gap-3 p-4 sm:px-5"
            >
                <h2 id="doctor-list-title" class="text-base font-semibold">
                    Daftar dokter
                </h2>
                <button
                    v-if="!showDoctor"
                    type="button"
                    class="btn"
                    @click="showDoctor = true"
                >
                    Tambah dokter
                </button>
            </header>
            <form
                v-if="showDoctor"
                class="mx-4 mb-4 grid gap-4 rounded-lg border border-slate-200 bg-slate-50 p-4 sm:mx-5 md:grid-cols-2 dark:border-slate-700 dark:bg-slate-800/50"
                @submit.prevent="saveDoctor"
            >
                <h2 class="text-base font-semibold md:col-span-2">
                    {{ doctorId ? 'Edit dokter' : 'Tambah dokter' }}
                </h2>
                <label class="field"
                    ><span>Nama & gelar <RequiredMark /></span
                    ><input
                        v-model="doctor.name"
                        v-focus
                        required
                        maxlength="150" /></label
                ><label class="field"
                    ><span>Nomor SIP <RequiredMark /></span
                    ><input
                        v-model="doctor.sip_number"
                        required
                        maxlength="100" /></label
                ><label class="field"
                    ><span>Poliklinik <RequiredMark /></span
                    ><select v-model="doctor.polyclinic_id" required>
                        <option value="" disabled>Pilih poli</option>
                        <option
                            v-for="item in polyclinics"
                            :key="item.id"
                            :value="item.id"
                        >
                            {{ item.name }}
                        </option>
                    </select></label
                ><label class="field"
                    >URL foto (HTTPS, opsional)<input
                        v-model="doctor.photo"
                        type="url"
                        maxlength="255"
                        placeholder="https://..." /></label
                ><label class="flex items-center gap-2 text-sm"
                    ><input
                        v-model="doctor.is_active"
                        type="checkbox"
                        class="size-4 accent-blue-700"
                    />
                    Dokter aktif</label
                >
                <div class="flex gap-2 md:col-span-2">
                    <button class="btn" :disabled="doctor.processing">
                        Simpan</button
                    ><button
                        type="button"
                        class="btn-secondary"
                        @click="closeDoctor"
                    >
                        Batal
                    </button>
                </div>
            </form>
            <div
                class="table-wrap rounded-none border-x-0 border-b-0"
                role="region"
                tabindex="0"
                aria-label="Daftar dokter"
            >
                <table role="table" class="w-full">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th role="columnheader">Dokter</th>
                            <th role="columnheader">Poli / status</th>
                            <th role="columnheader">Aksi</th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        <tr
                            role="row"
                            v-for="item in visibleDoctors"
                            :key="item.id"
                        >
                            <td role="cell" data-label="Dokter">
                                <div class="table-cell-value">
                                    <strong class="font-medium">{{
                                        item.name
                                    }}</strong>
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{
                                            doctorLicenseNumber(
                                                item.sip_number,
                                            ) || 'Nomor SIP belum diisi'
                                        }}
                                    </p>
                                </div>
                            </td>
                            <td role="cell" data-label="Poli / status">
                                <div class="table-cell-value">
                                    {{ item.polyclinic.name }}
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{
                                            item.is_active
                                                ? 'Aktif'
                                                : 'Nonaktif'
                                        }}
                                    </p>
                                </div>
                            </td>
                            <td role="cell" data-label="Aksi">
                                <div class="table-cell-value">
                                    <div
                                        class="flex flex-wrap gap-x-3 gap-y-2 text-xs font-medium"
                                    >
                                        <button
                                            class="text-blue-700 dark:text-blue-400"
                                            @click="editDoctor(item)"
                                        >
                                            Edit</button
                                        ><button
                                            class="text-rose-600"
                                            @click="remove('doctors', item.id)"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <tr role="row" v-if="!visibleDoctors.length">
                            <td
                                role="cell"
                                colspan="3"
                                class="py-8 text-center text-slate-400"
                            >
                                {{
                                    search.doctors.trim()
                                        ? 'Tidak ada dokter yang cocok.'
                                        : 'Belum ada dokter.'
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </ClinicLayout>
</template>
