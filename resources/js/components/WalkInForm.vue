<script setup lang="ts">
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import RequiredMark from '@/components/RequiredMark.vue';
import { walkIn } from '@/routes/admin';
import type { Schedule } from '@/types/clinic';

defineProps<{ schedules: Schedule[]; today: string }>();
const emit = defineEmits<{ registered: [] }>();
const walk = useForm({
    patient_identifier: '',
    name: '',
    nik: '',
    birth_date: '',
    gender: '',
    phone: '',
    address: '',
    schedule_id: '',
    complaint: '',
});
const registered = ref(true);
function submitWalk() {
    walk.transform((data) =>
        registered.value
            ? {
                  patient_identifier: data.patient_identifier,
                  schedule_id: data.schedule_id,
                  complaint: data.complaint,
              }
            : {
                  name: data.name,
                  nik: data.nik,
                  birth_date: data.birth_date,
                  gender: data.gender,
                  phone: data.phone,
                  address: data.address,
                  schedule_id: data.schedule_id,
                  complaint: data.complaint,
              },
    ).post(walkIn().url, {
        preserveScroll: true,
        onSuccess: () => {
            walk.reset();
            emit('registered');
        },
    });
}
</script>

<template>
    <form class="card mb-8 flex flex-col gap-5" @submit.prevent="submitWalk">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-semibold">Pendaftaran walk-in</h2>
            <label class="flex items-center gap-2 text-sm"
                ><input
                    v-model="registered"
                    type="checkbox"
                    class="size-4 accent-blue-700"
                />
                Pasien sudah terdaftar</label
            >
        </div>
        <label v-if="registered" class="field"
            ><span>Nomor RM atau NIK <RequiredMark /></span
            ><input
                v-model="walk.patient_identifier"
                required
                placeholder="Masukkan No. RM / 16 digit NIK" /></label
        ><template v-else
            ><div class="clinic-grid gap-5 [--clinic-column-min:17rem]">
                <label class="field"
                    ><span>Nama lengkap <RequiredMark /></span
                    ><input
                        v-model="walk.name"
                        required
                        maxlength="150" /></label
                ><label class="field"
                    ><span>NIK <RequiredMark /></span
                    ><input
                        v-model="walk.nik"
                        inputmode="numeric"
                        pattern="[0-9]{16}"
                        maxlength="16"
                        required /></label
                ><label class="field"
                    ><span>Tanggal lahir <RequiredMark /></span
                    ><input
                        v-model="walk.birth_date"
                        type="date"
                        :max="today"
                        required /></label
                ><label class="field"
                    ><span>Jenis kelamin <RequiredMark /></span
                    ><select v-model="walk.gender" required>
                        <option value="" disabled>Pilih</option>
                        <option value="male">Laki-laki</option>
                        <option value="female">Perempuan</option>
                    </select></label
                ><label class="field"
                    ><span>Nomor WhatsApp <RequiredMark /></span
                    ><input v-model="walk.phone" type="tel" required /></label
                ><label class="field"
                    ><span>Alamat <RequiredMark /></span
                    ><input
                        v-model="walk.address"
                        minlength="5"
                        maxlength="1000"
                        required
                /></label></div></template
        ><label class="field"
            ><span>Sesi praktik hari ini <RequiredMark /></span
            ><select v-model="walk.schedule_id" required>
                <option value="" disabled>Pilih dokter</option>
                <option
                    v-for="schedule in schedules.filter((s) => s.is_active)"
                    :key="schedule.id"
                    :value="schedule.id"
                >
                    {{ schedule.doctor.name }} ·
                    {{ schedule.doctor.polyclinic.name }} ·
                    {{ schedule.start_time.slice(0, 5) }}–{{
                        schedule.end_time.slice(0, 5)
                    }}
                </option>
            </select></label
        ><label class="field"
            ><span>Keluhan awal <RequiredMark /></span
            ><textarea
                v-model="walk.complaint"
                required
                minlength="5"
                maxlength="2000"
                rows="2"
            ></textarea></label
        ><button
            class="btn min-h-11 @min-[29rem]/content:self-start"
            :disabled="walk.processing"
        >
            Daftarkan & check-in pasien
        </button>
    </form>
</template>
