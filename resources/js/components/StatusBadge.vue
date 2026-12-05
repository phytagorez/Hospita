<script setup lang="ts">
import { statuses } from '@/types/clinic';
defineProps<{ status: string }>();
</script>
<template>
    <span
        :class="[
            'inline-flex rounded-full px-2.5 py-1 text-xs font-medium',
            status === 'completed'
                ? 'bg-blue-50 text-blue-800 dark:bg-blue-400/15 dark:text-blue-200'
                : status === 'cancelled' || status === 'no_show'
                  ? 'bg-rose-50 text-rose-700 dark:bg-rose-950 dark:text-rose-300'
                  : status === 'examining'
                    ? 'bg-blue-50 text-blue-700 dark:bg-blue-400/15 dark:text-blue-200'
                    : 'bg-amber-50 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
        ]"
        >{{ statuses[status] || status }}</span
    >
</template>
