<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import ClinicLayout from '@/components/ClinicLayout.vue';
import { store } from '@/routes/login';
import { redirect } from '@/routes/google';
import { create as register } from '@/routes/registration';
import { request as forgot } from '@/routes/password';
defineProps<{ googleEnabled: boolean }>();
const form = useForm({ email: '', password: '', remember: false });
const showPassword = ref(false);
</script>
<template>
    <ClinicLayout title="Masuk">
        <div
            class="mx-auto my-[clamp(0.75rem,3cqi,2.5rem)] grid max-w-4xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm @min-[45rem]/content:grid-cols-[minmax(0,1fr)_minmax(0,1.08fr)] dark:border-slate-800 dark:bg-slate-900"
        >
            <section
                class="relative isolate hidden overflow-hidden bg-blue-950 @min-[45rem]/content:block"
            >
                <img
                    src="/images/consultation.jpg"
                    alt=""
                    class="absolute inset-0 -z-20 h-full w-full object-cover opacity-80"
                    fetchpriority="high"
                />
            </section>
            <form
                class="flex min-w-0 flex-col justify-center gap-4 p-[clamp(1.5rem,4.6cqi,3rem)]"
                @submit.prevent="
                    form.post(store().url, {
                        onFinish: () => form.reset('password'),
                    })
                "
            >
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">
                        Masuk ke akun
                    </h1>
                </div>
                <label class="field"
                    >Email<input
                        v-model="form.email"
                        type="email"
                        autocomplete="username"
                        required
                        placeholder="nama@gmail.com"
                /></label>
                <div class="field">
                    <div class="flex items-center justify-between gap-3">
                        <label for="password">Kata sandi</label>
                        <Link
                            :href="forgot()"
                            class="font-semibold text-blue-700 hover:underline dark:text-blue-300"
                            >Lupa kata sandi?</Link
                        >
                    </div>
                    <div class="relative">
                        <input
                            id="password"
                            v-model="form.password"
                            :type="showPassword ? 'text' : 'password'"
                            class="pr-14"
                            autocomplete="current-password"
                            required
                        />
                        <button
                            type="button"
                            class="absolute inset-y-0 right-1 flex w-12 items-center justify-center rounded-lg text-slate-500 hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-blue-600 dark:hover:text-blue-300"
                            :aria-label="
                                showPassword
                                    ? 'Sembunyikan kata sandi'
                                    : 'Tampilkan kata sandi'
                            "
                            :aria-pressed="showPassword"
                            aria-controls="password"
                            @click="showPassword = !showPassword"
                        >
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                aria-hidden="true"
                                class="size-5"
                            >
                                <path
                                    d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"
                                />
                                <circle cx="12" cy="12" r="3" />
                                <path v-if="showPassword" d="m3 3 18 18" />
                            </svg>
                        </button>
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-500"
                    ><input
                        v-model="form.remember"
                        type="checkbox"
                        class="size-4 accent-blue-700"
                    />
                    Ingat saya</label
                ><button class="btn justify-center" :disabled="form.processing">
                    {{ form.processing ? 'Sedang masuk…' : 'Masuk' }}
                </button>
                <div
                    v-if="googleEnabled"
                    class="flex items-center gap-3 text-xs text-slate-500 dark:text-slate-400"
                    aria-hidden="true"
                >
                    <span
                        class="h-px flex-1 bg-slate-200 dark:bg-slate-700"
                    ></span>
                    atau
                    <span
                        class="h-px flex-1 bg-slate-200 dark:bg-slate-700"
                    ></span>
                </div>
                <a
                    v-if="googleEnabled"
                    :href="redirect.url()"
                    class="btn-secondary w-full"
                    ><svg
                        width="18"
                        height="18"
                        viewBox="0 0 48 48"
                        aria-hidden="true"
                        class="shrink-0"
                    >
                        <path
                            fill="#4285F4"
                            d="M43.61 24.46c0-1.36-.12-2.67-.34-3.93H24v7.44h11a9.4 9.4 0 0 1-4.08 6.17v5h6.61c3.87-3.58 6.08-8.85 6.08-14.68Z"
                        />
                        <path
                            fill="#34A853"
                            d="M24 44c5.5 0 10.13-1.82 13.51-4.93l-6.61-5c-1.83 1.23-4.16 1.96-6.9 1.96-5.32 0-9.83-3.59-11.44-8.41H5.74v5.15A20 20 0 0 0 24 44Z"
                        />
                        <path
                            fill="#FBBC05"
                            d="M12.56 27.62a12.03 12.03 0 0 1 0-7.24v-5.15H5.74a20 20 0 0 0 0 17.54l6.82-5.15Z"
                        />
                        <path
                            fill="#EA4335"
                            d="M24 11.97c3 0 5.69 1.03 7.81 3.05l5.86-5.86A19.22 19.22 0 0 0 24 4 20 20 0 0 0 5.74 15.23l6.82 5.15C14.17 15.56 18.68 11.97 24 11.97Z"
                        />
                    </svg>
                    Lanjutkan dengan Google</a
                >
                <p
                    class="text-center text-sm text-slate-600 dark:text-slate-300"
                >
                    Belum punya akun?
                    <Link
                        :href="register()"
                        class="font-semibold text-blue-700 hover:underline dark:text-blue-300"
                        >Daftar akun</Link
                    >
                </p>
            </form>
        </div>
    </ClinicLayout>
</template>
