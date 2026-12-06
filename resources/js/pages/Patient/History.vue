<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import DatePicker from '@/components/DatePicker.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import ReservationTable from '@/components/ReservationTable.vue';
import ClinicLayout from '@/layouts/ClinicLayout.vue';
import { history } from '@/routes/patient';
import type { Pagination, Reservation } from '@/types/clinic';

const props = defineProps<{
    reservations: Pagination<Reservation>;
    filters: { from: string; to: string };
}>();
const filterForm = useForm({ ...props.filters });

watch(
    () => [props.filters.from, props.filters.to] as const,
    ([from, to]) => filterForm.defaults({ from, to }).reset().clearErrors(),
);

function applyFilters() {
    filterForm
        .transform(({ from, to }) => ({
            ...(from ? { from } : {}),
            ...(to ? { to } : {}),
        }))
        .get(history().url, {
            preserveState: true,
            preserveScroll: true,
        });
}

function resetFilters() {
    filterForm.from = '';
    filterForm.to = '';
    applyFilters();
}
</script>

<template>
    <ClinicLayout title="Riwayat kunjungan">
        <form class="card mb-5 space-y-3" @submit.prevent="applyFilters">
            <div class="flex flex-wrap items-end gap-3">
                <DatePicker
                    v-model="filterForm.from"
                    label="Dari tanggal"
                    :max="filterForm.to || undefined"
                    clearable
                    class="min-w-0 flex-[1_1_11rem]"
                />
                <DatePicker
                    v-model="filterForm.to"
                    label="Sampai tanggal"
                    :min="filterForm.from || undefined"
                    clearable
                    class="min-w-0 flex-[1_1_11rem]"
                />
                <div class="flex w-full flex-wrap gap-2 sm:w-auto">
                    <button
                        v-if="
                            filters.from ||
                            filters.to ||
                            filterForm.from ||
                            filterForm.to
                        "
                        type="button"
                        class="btn-secondary flex-1 sm:flex-none"
                        :disabled="filterForm.processing"
                        @click="resetFilters"
                    >
                        Reset
                    </button>
                    <button
                        type="submit"
                        class="btn flex-1 sm:flex-none"
                        :disabled="filterForm.processing"
                    >
                        Tampilkan
                    </button>
                </div>
            </div>
            <p
                v-if="filterForm.errors.from || filterForm.errors.to"
                class="text-sm text-rose-700 dark:text-rose-300"
                role="alert"
            >
                {{ filterForm.errors.from ?? filterForm.errors.to }}
            </p>
        </form>
        <ReservationTable :reservations="reservations.data" visit-history />
        <PaginationLinks :links="reservations.links" />
    </ClinicLayout>
</template>
