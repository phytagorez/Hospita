<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import ClinicLayout from '@/components/ClinicLayout.vue';
import { login } from '@/routes';
import { request as forgot } from '@/routes/password';

const props = defineProps<{
    mode: 'register' | 'confirm' | 'complete' | 'forgot' | 'reset';
    action: string;
    email?: string;
    token?: string;
}>();

const titles = {
    register: 'Daftar akun',
    confirm: 'Konfirmasi email',
    complete: 'Lengkapi akun',
    forgot: 'Lupa kata sandi',
    reset: 'Atur ulang kata sandi',
};

const descriptions = {
    register:
        'Buat akun dengan nama, email, dan kata sandi. Setelah email terverifikasi, isi data pasien di Profil.',
    confirm: 'Aktifkan akun Anda untuk melanjutkan ke Profil.',
    complete: 'Masukkan nama dan buat kata sandi untuk akun Anda.',
    forgot: 'Masukkan email akun Anda untuk menerima tautan pemulihan.',
    reset: 'Buat kata sandi baru untuk akun Anda.',
};

const form = useForm({
    name: '',
    email: props.email ?? '',
    token: props.token ?? '',
    password: '',
    password_confirmation: '',
});
const settingPassword = computed(
    () => props.mode !== 'forgot' && props.mode !== 'confirm',
);

function submit() {
    form.post(props.action, {
        preserveScroll: true,
        onSuccess: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <ClinicLayout :title="titles[mode]" public-page>
        <form
            class="card mx-auto my-5 flex max-w-md flex-col gap-4 sm:my-9 sm:p-8"
            @submit.prevent="submit"
        >
            <div class="mb-1">
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ titles[mode] }}
                </h1>
                <p
                    class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300"
                >
                    {{ descriptions[mode] }}
                </p>
            </div>

            <label
                v-if="mode === 'register' || mode === 'complete'"
                class="field"
            >
                Nama lengkap
                <input
                    v-model="form.name"
                    autocomplete="name"
                    maxlength="150"
                    required
                />
            </label>
            <label class="field">
                Email
                <input
                    v-model="form.email"
                    type="email"
                    autocomplete="email"
                    maxlength="254"
                    :readonly="mode === 'complete' || mode === 'confirm'"
                    required
                />
            </label>
            <template v-if="settingPassword">
                <label class="field">
                    {{ mode === 'reset' ? 'Kata sandi baru' : 'Kata sandi' }}
                    <input
                        v-model="form.password"
                        type="password"
                        autocomplete="new-password"
                        minlength="12"
                        required
                    />
                    <span class="font-normal"
                        >Gunakan minimal 12 karakter.</span
                    >
                </label>
                <label class="field">
                    Konfirmasi kata sandi
                    <input
                        v-model="form.password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        minlength="12"
                        required
                    />
                </label>
            </template>
            <button class="btn" :disabled="form.processing">
                {{
                    form.processing
                        ? 'Memproses…'
                        : mode === 'register'
                          ? 'Daftar akun'
                          : mode === 'confirm' || mode === 'complete'
                            ? 'Aktifkan akun'
                            : mode === 'reset'
                              ? 'Simpan kata sandi'
                              : 'Kirim tautan'
                }}
            </button>
            <p class="text-center text-sm text-slate-600 dark:text-slate-300">
                <template
                    v-if="
                        mode === 'register' ||
                        mode === 'complete' ||
                        mode === 'confirm'
                    "
                    >Sudah punya akun?
                </template>
                <Link
                    :href="login()"
                    class="font-semibold text-blue-700 hover:underline dark:text-blue-300"
                >
                    {{
                        mode === 'register' ||
                        mode === 'complete' ||
                        mode === 'confirm'
                            ? 'Masuk'
                            : 'Kembali ke halaman masuk'
                    }}
                </Link>
            </p>
            <Link
                v-if="mode === 'reset' && form.errors.email"
                :href="forgot()"
                class="text-center text-sm font-semibold text-blue-700 hover:underline dark:text-blue-300"
                >Minta tautan baru</Link
            >
        </form>
    </ClinicLayout>
</template>
