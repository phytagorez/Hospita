<script setup lang="ts">
import { ref, computed } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import DatePicker from '@/components/DatePicker.vue';
import RequiredMark from '@/components/RequiredMark.vue';
import ClinicLayout from '@/layouts/ClinicLayout.vue';
import { index, store } from '@/routes/admin/billing';
import { receipt } from '@/routes/reservations';
import { money, type Reservation } from '@/types/clinic';
const props = defineProps<{
    reservations: Reservation[];
    date: string;
    revenue: number;
}>();
const date = ref(props.date);
const selected = ref<Reservation | null>(null);
const verified = ref(false);
const form = useForm({ consultation_fee: 75000, payment_method: 'cash' });
const total = computed(
    () => (selected.value?.admin_fee ?? 0) + Number(form.consultation_fee || 0),
);
function submit() {
    if (!selected.value || !verified.value) return;
    form.post(store(selected.value.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            selected.value = null;
            form.reset();
        },
    });
}
</script>
<template>
    <ClinicLayout title="Kasir administrasi">
        <div class="clinic-grid mb-7 gap-5 [--clinic-column-min:12rem]">
            <div class="card">
                <p class="text-xs text-slate-500">
                    Pendapatan diterima pada tanggal ini
                </p>
                <p
                    class="mt-4 text-2xl font-semibold text-blue-700 dark:text-blue-400"
                >
                    {{ money(revenue) }}
                </p>
            </div>
            <div class="card">
                <p class="text-xs text-slate-500">Selesai, belum dibayar</p>
                <p class="mt-4 text-3xl font-semibold">
                    {{ reservations.filter((r) => !r.transaction).length }}
                </p>
            </div>
            <form
                class="card flex flex-wrap items-end gap-3"
                @submit.prevent="router.get(index().url, { date })"
            >
                <DatePicker
                    v-model="date"
                    label="Tanggal kunjungan"
                    class="min-w-0 flex-1"
                />
                <button class="btn-secondary">Lihat</button>
            </form>
        </div>
        <form
            v-if="selected"
            class="card mb-7 flex flex-col gap-5"
            @submit.prevent="submit"
        >
            <div class="flex justify-between gap-3">
                <h2 class="text-lg font-semibold">
                    Pembayaran · {{ selected.patient.user.name }}
                </h2>
                <button
                    type="button"
                    class="text-xs text-slate-500"
                    @click="selected = null"
                >
                    Tutup ✕
                </button>
            </div>
            <div
                class="grid gap-5 @min-[28rem]/content:grid-cols-2 @min-[57rem]/content:grid-cols-4"
            >
                <div>
                    <p class="field">Administrasi</p>
                    <p class="mt-3 text-lg font-semibold">
                        {{ money(selected.admin_fee) }}
                    </p>
                </div>
                <label class="field"
                    ><span>Biaya konsultasi (Rp) <RequiredMark /></span
                    ><input
                        v-model="form.consultation_fee"
                        type="number"
                        min="0"
                        max="10000000"
                        required /></label
                ><label class="field"
                    ><span>Metode pembayaran <RequiredMark /></span
                    ><select v-model="form.payment_method" required>
                        <option value="cash">Tunai</option>
                        <option value="qris">QRIS (verifikasi manual)</option>
                    </select></label
                >
                <div>
                    <p class="field">Total dibayar</p>
                    <p
                        class="mt-3 text-xl font-semibold text-blue-700 dark:text-blue-400"
                    >
                        {{ money(total) }}
                    </p>
                </div>
            </div>
            <p class="text-xs text-slate-400">
                QRIS dicatat setelah dana diverifikasi petugas. Aplikasi ini
                tidak terhubung dengan payment gateway.
            </p>
            <label
                class="flex items-start gap-3 text-sm text-slate-600 dark:text-slate-300"
            >
                <input
                    v-model="verified"
                    type="checkbox"
                    required
                    class="mt-0.5 size-4 shrink-0 accent-blue-700"
                />
                <span>
                    Saya telah memverifikasi penerimaan pembayaran sebesar
                    {{ money(total) }}. <RequiredMark />
                </span>
            </label>
            <button
                class="btn self-start"
                :disabled="form.processing || !verified"
            >
                Konfirmasi pelunasan
            </button>
        </form>
        <div
            class="table-wrap"
            role="region"
            tabindex="0"
            aria-label="Transaksi administrasi"
        >
            <table role="table" class="w-full">
                <thead role="rowgroup">
                    <tr role="row">
                        <th role="columnheader">Pasien / booking</th>
                        <th role="columnheader">Dokter</th>
                        <th role="columnheader">Administrasi</th>
                        <th role="columnheader">Pembayaran</th>
                        <th role="columnheader">Aksi</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    <tr role="row" v-for="item in reservations" :key="item.id">
                        <td role="cell" data-label="Pasien / booking">
                            <div class="table-cell-value">
                                {{ item.patient.user.name }}
                                <p
                                    class="mt-1 font-mono text-[10px] text-slate-400"
                                >
                                    {{ item.booking_code }}
                                </p>
                            </div>
                        </td>
                        <td role="cell" data-label="Dokter">
                            <div class="table-cell-value">
                                {{ item.schedule.doctor.name }}
                            </div>
                        </td>
                        <td role="cell" data-label="Administrasi">
                            <div class="table-cell-value">
                                {{ money(item.admin_fee) }}
                            </div>
                        </td>
                        <td role="cell" data-label="Pembayaran">
                            <div class="table-cell-value">
                                <span
                                    v-if="item.transaction"
                                    class="text-blue-700 dark:text-blue-400"
                                    >Lunas ·
                                    {{
                                        money(item.transaction.total_amount)
                                    }}</span
                                ><span
                                    v-else
                                    class="text-amber-700 dark:text-amber-400"
                                    >Belum dibayar</span
                                >
                            </div>
                        </td>
                        <td role="cell" data-label="Aksi">
                            <div class="table-cell-value">
                                <a
                                    v-if="item.transaction"
                                    :href="receipt.url(item.id)"
                                    class="inline-flex min-h-9 items-center text-xs font-semibold text-blue-700 hover:underline dark:text-blue-400"
                                    >Lihat nota</a
                                ><button
                                    v-else
                                    class="btn-secondary text-xs"
                                    @click="
                                        selected = item;
                                        verified = false;
                                    "
                                >
                                    Input pembayaran
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr role="row" v-if="!reservations.length">
                        <td
                            role="cell"
                            colspan="5"
                            class="py-12 text-center text-slate-400"
                        >
                            Belum ada pemeriksaan selesai pada tanggal ini.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </ClinicLayout>
</template>
