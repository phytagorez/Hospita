<script setup lang="ts">
// layout ini menyediakan navigasi, kerangka halaman publik, dan menu sesuai peran pengguna.
// tombol keluar meminta konfirmasi sebelum post /logout dikirim ke authcontroller.

import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { confirmAction, showError, showSuccess } from '@/lib/alerts';
import ClinicIcon from '@/components/ClinicIcon.vue';
import { dashboard, home, login, logout, policies, schedules } from '@/routes';
import { profile, history } from '@/routes/patient';
import { index as queue } from '@/routes/admin/queue';
import {
    index as master,
    schedules as management,
} from '@/routes/admin/master';
import { index as patients } from '@/routes/admin/patients';
import { index as billing } from '@/routes/admin/billing';
import { reports } from '@/routes/admin';

const props = withDefaults(
    defineProps<{
        title: string;
        eyebrow?: string;
        description?: string;
        publicPage?: boolean;
    }>(),
    { publicPage: false },
);
const page = usePage();
const user = computed(() => page.props.auth.user);
const workspace = computed(() => Boolean(user.value && !props.publicPage));
const isAccountPage = computed(() => {
    const path = page.url.split('?')[0];
    return (
        path === login().url ||
        /^\/(daftar|lupa-kata-sandi|atur-ulang-kata-sandi)(\/|$)/.test(path)
    );
});
const drawerOpen = ref(false);
const desktopSidebar = ref(true);
const sidebar = ref<HTMLElement>();
let pressedBackdrop = false;
const compactOverride = ref<boolean | null>(null);
const roomySidebar = ref(false);
const compact = computed(() => compactOverride.value ?? !roomySidebar.value);
const compactPreference = 'hospia-sidebar-compact';
let desktopMedia: MediaQueryList | undefined;
let roomyMedia: MediaQueryList | undefined;

function updateSidebarWidth() {
    if (desktopMedia?.matches) closeDrawer();
    desktopSidebar.value = desktopMedia?.matches ?? true;
    roomySidebar.value = roomyMedia?.matches ?? false;
}

function openDrawer() {
    if (!(sidebar.value instanceof HTMLDialogElement)) return;

    pressedBackdrop = false;
    sidebar.value.showModal();
    drawerOpen.value = true;
}

function closeDrawer() {
    if (sidebar.value instanceof HTMLDialogElement && sidebar.value.open) {
        sidebar.value.close();
    }
    drawerOpen.value = false;
}

function syncDrawerState() {
    drawerOpen.value =
        sidebar.value instanceof HTMLDialogElement && sidebar.value.open;
}

async function confirmLogout() {
    const wasDrawerOpen = drawerOpen.value;
    closeDrawer();

    const confirmed = await confirmAction(
        'Apakah Anda yakin ingin keluar?',
        'Anda perlu masuk kembali untuk mengakses akun.',
        'Ya, keluar',
    );

    if (confirmed) {
        router.post(logout().url);
    } else if (wasDrawerOpen) {
        openDrawer();
    }
}

function isOutsideDrawer(event: PointerEvent, dialog: HTMLDialogElement) {
    const bounds = dialog.getBoundingClientRect();

    return (
        event.clientX < bounds.left ||
        event.clientX > bounds.right ||
        event.clientY < bounds.top ||
        event.clientY > bounds.bottom
    );
}

function trackDrawerPress(event: PointerEvent) {
    const dialog = event.currentTarget;
    pressedBackdrop =
        dialog instanceof HTMLDialogElement &&
        !('closedBy' in HTMLDialogElement.prototype) &&
        isOutsideDrawer(event, dialog);
}

function closeDrawerOnBackdrop(event: PointerEvent) {
    const dialog = event.currentTarget;
    if (
        pressedBackdrop &&
        dialog instanceof HTMLDialogElement &&
        isOutsideDrawer(event, dialog)
    ) {
        closeDrawer();
    }
    pressedBackdrop = false;
}

onMounted(() => {
    const saved = window.localStorage.getItem(compactPreference);
    compactOverride.value =
        saved === 'true' ? true : saved === 'false' ? false : null;
    desktopMedia = window.matchMedia('(min-width: 64rem)');
    roomyMedia = window.matchMedia('(min-width: 80rem)');
    updateSidebarWidth();
    desktopMedia.addEventListener('change', updateSidebarWidth);
    roomyMedia.addEventListener('change', updateSidebarWidth);
});
onUnmounted(() => {
    desktopMedia?.removeEventListener('change', updateSidebarWidth);
    roomyMedia?.removeEventListener('change', updateSidebarWidth);
});
function toggleSidebar() {
    const next = !compact.value;
    compactOverride.value = next === !roomySidebar.value ? null : next;
    if (compactOverride.value === null) {
        window.localStorage.removeItem(compactPreference);
    } else {
        window.localStorage.setItem(compactPreference, String(next));
    }
}
watch(
    () => page.props.flash,
    (flash) => {
        if (typeof window === 'undefined') return;
        if (flash?.error) showError(flash.error);
        else if (flash?.success) showSuccess(flash.success);
    },
    { immediate: true },
);
const nav = computed(() =>
    user.value?.role === 'admin'
        ? [
              { title: 'Dashboard', icon: 'grid', route: dashboard() },
              { title: 'Kasir administrasi', icon: 'wallet', route: billing() },
              { title: 'Meja antrean', icon: 'ticket', route: queue() },
              { title: 'Poli & dokter', icon: 'doctor', route: master() },
              {
                  title: 'Jadwal praktik',
                  icon: 'calendar',
                  route: management(),
              },
              { title: 'Database pasien', icon: 'users', route: patients() },
              { title: 'Laporan', icon: 'chart', route: reports() },
          ]
        : [
              { title: 'Dashboard', icon: 'grid', route: dashboard() },
              { title: 'Cari dokter', icon: 'doctor', route: schedules() },
              { title: 'Riwayat kunjungan', icon: 'clock', route: history() },
              { title: 'Profil saya', icon: 'user', route: profile() },
          ],
);
const active = (url: string) => page.url.split('?')[0] === url;
const initials = computed(() =>
    user.value?.name
        .split(' ')
        .slice(0, 2)
        .map((part) => part[0])
        .join(''),
);
const todayLabel = new Intl.DateTimeFormat('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    timeZone: 'Asia/Jakarta',
}).format(new Date());
</script>

<template>
    <div
        class="clinic-shell min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100"
    >
        <Head :title="title" />
        <a
            href="#clinic-content"
            class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-blue-700 focus:px-4 focus:py-3 focus:text-white print:hidden"
            >Langsung ke konten</a
        >
        <component
            v-if="user && !publicPage"
            :is="desktopSidebar ? 'aside' : 'dialog'"
            id="clinic-sidebar"
            ref="sidebar"
            :aria-label="desktopSidebar ? undefined : 'Menu utama'"
            :closedby="desktopSidebar ? undefined : 'any'"
            :class="[
                compact ? 'lg:w-20' : 'lg:w-60',
                desktopSidebar
                    ? 'hidden lg:flex'
                    : 'clinic-drawer m-0 h-dvh max-h-none w-60 max-w-[calc(100vw-2rem)] backdrop:bg-slate-950/40 open:flex lg:hidden',
                'fixed inset-y-0 left-0 z-40 flex-col overflow-y-auto border-r border-slate-200 bg-white px-3 pb-4 text-slate-700 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300 print:hidden',
            ]"
            @close="syncDrawerState"
            @pointerdown="trackDrawerPress"
            @pointerup="closeDrawerOnBackdrop"
        >
            <div
                class="mb-4 flex shrink-0 items-center gap-2 border-b border-slate-100 px-1 py-3 dark:border-slate-800"
                :class="desktopSidebar && compact ? 'flex-col' : 'min-h-16'"
            >
                <Link
                    :href="home()"
                    aria-label="Beranda Hospia"
                    class="flex min-w-0 items-center gap-2.5"
                >
                    <img
                        class="clinic-logo"
                        src="/images/hospia-mark.png"
                        alt=""
                        width="192"
                        height="192"
                    />
                    <span
                        class="text-xl font-semibold tracking-tight text-slate-950 dark:text-white"
                        :class="{ 'lg:sr-only': compact }"
                    >
                        Hospia
                    </span>
                </Link>
                <button
                    v-if="!desktopSidebar"
                    type="button"
                    class="ml-auto grid size-9 place-items-center rounded-lg text-xl"
                    aria-label="Tutup navigasi"
                    autofocus
                    @click="closeDrawer"
                >
                    <ClinicIcon name="close" :size="19" />
                </button>
                <button
                    v-if="desktopSidebar"
                    type="button"
                    :class="{ 'ml-auto': !compact }"
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-lg text-slate-600 hover:bg-blue-50 hover:text-blue-800 dark:border-slate-700 dark:text-slate-300"
                    :aria-label="
                        compact ? 'Perluas sidebar' : 'Ringkas sidebar'
                    "
                    :title="compact ? 'Perluas sidebar' : 'Ringkas sidebar'"
                    :aria-expanded="!compact"
                    aria-controls="clinic-sidebar"
                    @click="toggleSidebar"
                >
                    <ClinicIcon name="sidebar" :size="18" />
                </button>
            </div>
            <p
                class="mb-3 px-2 text-xs font-semibold text-slate-500"
                :class="{ 'lg:sr-only': compact }"
            >
                {{ user.role === 'admin' ? 'Administrasi' : 'Akun pasien' }}
            </p>
            <nav class="flex flex-col gap-1" aria-label="Menu utama">
                <Link
                    v-for="item in nav"
                    :key="item.title"
                    :href="item.route"
                    :title="compact ? item.title : undefined"
                    :aria-current="active(item.route.url) ? 'page' : undefined"
                    :class="[
                        'flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-blue-600',
                        compact ? 'lg:justify-center lg:px-0' : '',
                        active(item.route.url)
                            ? 'bg-blue-700 font-semibold text-white dark:bg-blue-600'
                            : 'hover:bg-slate-100 hover:text-blue-800 dark:hover:bg-slate-800 dark:hover:text-blue-200',
                    ]"
                    @click="closeDrawer"
                >
                    <ClinicIcon :name="item.icon" :size="19" class="shrink-0" />
                    <span :class="{ 'lg:sr-only': compact }">{{
                        item.title
                    }}</span>
                </Link>
            </nav>
            <div
                class="mt-auto border-t border-slate-100 pt-3 dark:border-slate-800"
            >
                <button
                    type="button"
                    class="flex h-11 w-full items-center gap-3 rounded-lg bg-rose-50 px-3 text-sm font-semibold text-rose-800 transition-colors hover:bg-rose-100 focus-visible:outline-2 focus-visible:outline-rose-600 dark:bg-rose-950/60 dark:text-rose-200 dark:hover:bg-rose-950"
                    :class="{ 'lg:justify-center lg:px-0': compact }"
                    :title="compact ? 'Keluar dari akun' : undefined"
                    @click="confirmLogout"
                >
                    <ClinicIcon name="logout" :size="18" class="shrink-0" />
                    <span :class="{ 'lg:sr-only': compact }"
                        >Keluar dari akun</span
                    >
                </button>
            </div>
        </component>
        <div
            :class="
                user && !publicPage
                    ? [compact ? 'lg:ml-20' : 'lg:ml-60', 'print:ml-0']
                    : ''
            "
        >
            <header
                class="sticky top-0 z-20 border-b border-slate-200/80 bg-white dark:border-slate-800 dark:bg-slate-900 print:hidden"
            >
                <div
                    :class="[
                        'clinic-frame mx-auto flex min-h-16 items-center justify-between gap-2 py-2 sm:gap-4',
                        publicPage || !user
                            ? 'max-w-[88rem]'
                            : 'max-w-[112rem]',
                    ]"
                >
                    <Link
                        v-if="publicPage || !user"
                        :href="home()"
                        class="flex shrink-0 items-center gap-2.5"
                    >
                        <img
                            class="clinic-logo"
                            src="/images/hospia-mark.png"
                            alt=""
                            width="192"
                            height="192"
                        />
                        <span
                            class="text-2xl font-bold tracking-tight text-blue-950 dark:text-white"
                            >Hospia</span
                        >
                    </Link>
                    <div
                        v-else
                        class="flex min-w-0 items-center gap-2 sm:gap-4"
                    >
                        <button
                            type="button"
                            class="btn-secondary p-2 lg:hidden"
                            :aria-expanded="drawerOpen"
                            aria-label="Buka navigasi"
                            aria-controls="clinic-sidebar"
                            aria-haspopup="dialog"
                            @click="openDrawer"
                        >
                            <ClinicIcon name="menu" />
                        </button>
                        <h1
                            class="min-w-0 text-base font-semibold tracking-tight sm:text-xl"
                        >
                            {{ title }}
                        </h1>
                    </div>
                    <nav
                        v-if="!workspace && !isAccountPage"
                        class="hidden items-center gap-4 text-sm text-slate-500 md:flex lg:gap-8"
                        aria-label="Navigasi informasi"
                    >
                        <Link
                            :href="home().url + '#layanan'"
                            class="hover:text-blue-700"
                            >Layanan</Link
                        >
                        <Link
                            :href="home().url + '#tentang'"
                            class="hover:text-blue-700"
                            >Tentang Hospia</Link
                        >
                        <Link
                            :href="home().url + '#cara-kerja'"
                            class="hover:text-blue-700"
                            >Cara reservasi</Link
                        >
                    </nav>
                    <div
                        v-if="user && !publicPage"
                        class="flex min-w-0 shrink-0 items-center gap-2 sm:gap-4"
                    >
                        <Link
                            :href="schedules()"
                            class="hidden items-center gap-2 border-r border-slate-200 pr-5 text-xs text-slate-500 hover:text-blue-700 sm:flex"
                            ><ClinicIcon name="calendar" :size="17" />Jadwal
                            dokter</Link
                        >
                        <span
                            class="grid size-10 shrink-0 place-items-center rounded-full bg-blue-100 text-xs font-bold text-blue-800"
                            >{{ initials }}</span
                        >
                        <div
                            class="hidden max-w-40 min-w-0 sm:block xl:max-w-56"
                        >
                            <p
                                class="truncate text-sm font-semibold"
                                :title="user.name"
                            >
                                {{ user.name }}
                            </p>
                            <p class="mt-0.5 text-[11px] text-slate-400">
                                {{
                                    user.role === 'admin'
                                        ? 'Administrator'
                                        : 'Pasien'
                                }}
                            </p>
                        </div>
                    </div>
                    <Link
                        v-else-if="!isAccountPage"
                        :href="user ? dashboard() : login()"
                        class="btn shrink-0 px-3 sm:px-5"
                        >{{ user ? 'Dashboard saya' : 'Masuk / Daftar' }}</Link
                    >
                </div>
            </header>
            <main
                id="clinic-content"
                tabindex="-1"
                :class="[
                    'clinic-frame @container/content mx-auto min-w-0 scroll-mt-24 py-[clamp(1.25rem,2.5vw,2.75rem)] print:px-0',
                    publicPage ? 'max-w-[88rem]' : 'max-w-[112rem]',
                ]"
            >
                <div
                    v-if="workspace"
                    class="mb-5 flex flex-wrap items-center justify-between gap-x-6 gap-y-2 print:hidden"
                >
                    <p
                        v-if="description"
                        class="max-w-2xl text-sm leading-6 text-slate-600 dark:text-slate-400"
                    >
                        {{ description }}
                    </p>
                    <span
                        class="ml-auto text-xs font-medium text-slate-500 dark:text-slate-400"
                        >{{ todayLabel }}</span
                    >
                </div>
                <div
                    v-else-if="!publicPage && !isAccountPage"
                    class="mb-7 print:hidden"
                >
                    <p v-if="eyebrow" class="section-kicker mb-2">
                        {{ eyebrow }}
                    </p>
                    <h1
                        class="scroll-mt-24 text-[clamp(1.5rem,1.1rem+1.25cqi,2.25rem)] font-semibold tracking-tight"
                    >
                        {{ title }}
                    </h1>
                    <p
                        v-if="description"
                        class="mt-2 max-w-2xl text-sm leading-6 text-slate-500 dark:text-slate-400"
                    >
                        {{ description }}
                    </p>
                </div>
                <slot />
                <footer
                    class="mt-12 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 py-6 text-xs text-slate-400 dark:border-slate-800 print:hidden"
                >
                    <span>© {{ new Date().getFullYear() }} Hospia</span>
                    <nav
                        aria-label="Kebijakan layanan"
                        class="flex flex-wrap gap-x-4 gap-y-2 text-slate-600 dark:text-slate-400"
                    >
                        <Link
                            :href="policies().url + '#privasi'"
                            class="hover:text-blue-700"
                            >Privasi</Link
                        >
                        <Link
                            :href="policies().url + '#ketentuan'"
                            class="hover:text-blue-700"
                            >Ketentuan layanan</Link
                        >
                        <Link
                            :href="policies().url + '#cookie'"
                            class="hover:text-blue-700"
                            >Cookie</Link
                        >
                        <Link
                            :href="policies().url + '#reservasi'"
                            class="hover:text-blue-700"
                            >Reservasi & pembatalan</Link
                        >
                    </nav>
                </footer>
            </main>
        </div>
    </div>
</template>
