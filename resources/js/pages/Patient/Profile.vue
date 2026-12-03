<script setup lang="ts">
// halaman profil menampilkan dan memperbarui data pasien, seperti nomor telepon dan alamat.
// get /profil memuat profil. put /profil mengirim perubahan ke patientcontroller.
// patientprofilerequest memvalidasi isian sebelum data disimpan ke model patientprofile.

import { useForm } from '@inertiajs/vue3';
import ClinicLayout from '@/layouts/ClinicLayout.vue';
import { update } from '@/routes/patient';
import { dateLabel, type Patient } from '@/types/clinic';
const props = defineProps<{ profile: Patient | null }>();
const form = useForm({
    nik: '',
    birth_date: '',
    gender: '',
    blood_type: 'unknown',
    phone: props.profile?.phone ?? '',
    address: props.profile?.address ?? '',
});
function submit() {
    form.transform((data) =>
        props.profile ? { phone: data.phone, address: data.address } : data,
    ).put(update().url, {
        preserveScroll: true,
        onSuccess: ({ props: updated }) => {
            const saved = updated.profile as Patient | null | undefined;
            if (saved)
                form.defaults({
                    phone: saved.phone,
                    address: saved.address,
                }).reset();
        },
    });
}
</script>
<template>
    <ClinicLayout
        :title="profile ? 'Profil pasien' : 'Lengkapi profil'"
        :description="
            profile
                ? 'Perbarui kontak agar klinik dapat menghubungi Anda.'
                : 'Identitas ini digunakan untuk penerbitan nomor rekam medis dan pendaftaran kunjungan.'
        "
    >
        <div
            class="grid gap-4 @min-[49rem]/content:grid-cols-[minmax(15rem,0.8fr)_minmax(0,1.2fr)]"
        >
            <aside class="card self-start">
                <p class="section-kicker">Kartu pasien</p>
                <h2 class="mt-2 text-xl font-semibold break-words">
                    {{ $page.props.auth.user?.name }}
                </h2>
                <p
                    class="mt-1 text-sm break-words text-slate-600 dark:text-slate-400"
                >
                    {{ $page.props.auth.user?.email }}
                </p>
                <dl
                    class="mt-5 space-y-4 border-t border-slate-200 pt-4 text-sm dark:border-slate-800"
                >
                    <div>
                        <dt class="section-kicker">Nomor rekam medis</dt>
                        <dd
                            v-if="profile?.no_rm"
                            class="mt-1 font-mono font-semibold break-all text-blue-800 dark:text-blue-300"
                        >
                            {{ profile.no_rm }}
                        </dd>
                        <dd
                            v-else
                            class="mt-1 text-slate-600 dark:text-slate-400"
                        >
                            Diterbitkan setelah profil lengkap
                        </dd>
                    </div>
                    <template v-if="profile">
                        <div>
                            <dt class="section-kicker">NIK</dt>
                            <dd class="mt-1 tabular-nums">{{ profile.nik }}</dd>
                        </div>
                        <div>
                            <dt class="section-kicker">Tanggal lahir</dt>
                            <dd class="mt-1">
                                {{ dateLabel(profile.birth_date) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="section-kicker">Golongan darah</dt>
                            <dd class="mt-1">
                                {{
                                    !profile.blood_type ||
                                    profile.blood_type === 'unknown'
                                        ? 'Belum diketahui'
                                        : profile.blood_type
                                }}
                            </dd>
                        </div>
                    </template>
                </dl>
            </aside>
            <form
                class="card @container/profile flex flex-col gap-5"
                @submit.prevent="submit"
            >
                <h2 class="text-base font-semibold">
                    {{ profile ? 'Informasi kontak' : 'Data pasien' }}
                </h2>
                <template v-if="!profile"
                    ><label class="field"
                        >NIK<input
                            v-model="form.nik"
                            inputmode="numeric"
                            pattern="[0-9]{16}"
                            maxlength="16"
                            required
                            placeholder="16 digit nomor identitas"
                    /></label>
                    <div class="grid gap-5 @min-[26rem]/profile:grid-cols-2">
                        <label class="field"
                            >Tanggal lahir<input
                                v-model="form.birth_date"
                                type="date"
                                required /></label
                        ><label class="field"
                            >Jenis kelamin<select
                                v-model="form.gender"
                                required
                            >
                                <option value="" disabled>
                                    Pilih jenis kelamin
                                </option>
                                <option value="male">Laki-laki</option>
                                <option value="female">Perempuan</option>
                            </select></label
                        >
                    </div>
                    <label class="field"
                        >Golongan darah<select v-model="form.blood_type">
                            <option value="unknown">Belum diketahui</option>
                            <option
                                v-for="blood in ['A', 'B', 'AB', 'O']"
                                :key="blood"
                                :value="blood"
                            >
                                {{ blood }}
                            </option>
                        </select></label
                    ></template
                ><label class="field"
                    >Nomor WhatsApp<input
                        v-model="form.phone"
                        type="tel"
                        required
                        placeholder="081234567890" /></label
                ><label class="field"
                    >Alamat lengkap<textarea
                        v-model="form.address"
                        rows="3"
                        required
                        minlength="5"
                        maxlength="1000"
                    ></textarea></label
                ><button class="btn self-start" :disabled="form.processing">
                    Simpan profil
                </button>
                <p v-if="profile" class="text-xs text-slate-400">
                    Koreksi NIK dan tanggal lahir dapat dibantu oleh petugas
                    klinik setelah verifikasi identitas.
                </p>
            </form>
        </div>
    </ClinicLayout>
</template>
