<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    CalendarDays,
    CheckCircle2,
    Clock,
    MapPin,
    PackageSearch,
    ShoppingBag,
    Sparkles,
    Upload,
    UtensilsCrossed,
} from '@lucide/vue';
import { onBeforeUnmount, onMounted, ref } from 'vue';

interface JastipSession {
    id: number;
    name: string;
    scheduled_at: string;
    order_start_at: string | null;
    order_deadline_at: string;
    description: string | null;
    pickup_location: string | null;
    menus_count: number;
    display_status: 'open' | 'coming_soon' | 'closed';
}

defineProps<{
    sessions: JastipSession[];
}>();

const isScrolled = ref(false);

const handleScroll = () => {
    isScrolled.value = window.scrollY > 24;
};

onMounted(() => {
    handleScroll();
    window.addEventListener('scroll', handleScroll, { passive: true });
});

onBeforeUnmount(() => {
    window.removeEventListener('scroll', handleScroll);
});

const formatDateTime = (value: string): string => {
    return `${new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    }).format(new Date(value))} WIB`;
};
</script>

<template>
    <div class="relative flex min-h-screen flex-col overflow-hidden bg-[#FAF9F6] text-stone-900 selection:bg-emerald-200 selection:text-emerald-950">
        <Head title="OTR DIMAS ZAENAL — Pesan Makanan Terjadwal" />

        <!-- Animated ambient background blobs -->
        <div class="pointer-events-none fixed inset-0 -z-0 overflow-hidden" aria-hidden="true">
            <div class="blob blob-1 absolute -top-24 -left-24 h-[28rem] w-[28rem] rounded-full bg-emerald-300/35 blur-3xl" />
            <div class="blob blob-2 absolute top-1/4 -right-32 h-[30rem] w-[30rem] rounded-full bg-amber-300/30 blur-3xl" />
            <div class="blob blob-3 absolute -bottom-32 left-1/3 h-[26rem] w-[26rem] rounded-full bg-teal-200/35 blur-3xl" />
            <div class="bg-grid absolute inset-0 opacity-[0.35]" />
        </div>

        <!-- Fixed floating animated glass navbar -->
        <div class="fixed inset-x-0 top-0 z-30 px-3 pt-3 transition-all duration-300 sm:px-6 sm:pt-4">
            <header
                class="nav-float mx-auto flex items-center justify-between rounded-full border border-stone-200/80 bg-white/80 backdrop-blur-xl transition-all duration-500 ease-out"
                :class="
                    isScrolled
                        ? 'max-w-3xl px-3.5 py-2 shadow-xl shadow-stone-900/10 ring-1 ring-emerald-500/10 sm:px-5'
                        : 'max-w-5xl px-4 py-2.5 shadow-lg shadow-stone-900/5 sm:px-6 sm:py-3'
                "
            >
                <Link href="/" class="group flex items-center gap-2.5 sm:gap-3">
                    <div
                        class="flex items-center justify-center rounded-full bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-md shadow-emerald-500/25 transition-all duration-300 group-hover:scale-110 group-hover:rotate-6"
                        :class="isScrolled ? 'h-9 w-9' : 'h-10 w-10'"
                    >
                        <ShoppingBag class="transition-all duration-300" :class="isScrolled ? 'h-4 w-4' : 'h-5 w-5'" />
                    </div>
                    <div class="leading-tight">
                        <p
                            class="font-extrabold tracking-tight text-stone-900 transition-all duration-300"
                            :class="isScrolled ? 'text-sm' : 'text-base'"
                        >
                            OTR DIMAS ZAENAL
                        </p>
                        <p
                            v-show="!isScrolled"
                            class="hidden text-[11px] font-medium text-stone-500 sm:block"
                        >
                            Fresh · Terjadwal · Pickup
                        </p>
                    </div>
                </Link>

                <div class="flex items-center gap-2">
                    <Link
                        href="/login"
                        class="whitespace-nowrap rounded-full border border-stone-200 bg-white px-4 py-1.5 text-xs font-semibold text-stone-700 shadow-xs transition-all duration-300 hover:-translate-y-0.5 hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700"
                    >
                        Admin / Kasir
                    </Link>
                </div>
            </header>
        </div>

        <main class="relative z-10 mx-auto w-full max-w-5xl flex-1 space-y-12 px-4 pt-24 pb-12 sm:px-6 sm:pt-28 sm:pb-16">
            <!-- Hero -->
            <section class="mx-auto max-w-2xl space-y-5 text-center">
                <div class="animate-fade-up inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-white/80 px-4 py-1.5 text-xs font-semibold text-emerald-700 shadow-sm backdrop-blur">
                    <Sparkles class="h-3.5 w-3.5 animate-pulse text-amber-500" />
                    Slot Terbatas · Pesan Sekarang
                </div>

                <h1 class="animate-fade-up-delay-1 text-4xl font-extrabold tracking-tight text-stone-900 sm:text-6xl">
                    Amankan Menu Favoritmu,
                    <span class="bg-gradient-to-r from-emerald-600 via-teal-500 to-amber-500 bg-clip-text text-transparent">
                        Sebelum Kehabisan!
                    </span>
                </h1>

                <p class="animate-fade-up-delay-2 mx-auto max-w-lg text-sm leading-relaxed text-stone-600 sm:text-base">
                    Pilih lokasi OTR, tentukan menu favoritmu, bayar &amp; upload bukti bayar — semudah itu untuk amankan pesananmu!
                </p>

                <div class="animate-fade-up-delay-2 pt-1">
                    <Link
                        href="/jastip/cek-pesanan"
                        class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-white/90 px-5 py-2.5 text-sm font-bold text-emerald-700 shadow-sm backdrop-blur transition hover:-translate-y-0.5 hover:border-emerald-300 hover:bg-emerald-50 hover:shadow-md"
                    >
                        <PackageSearch class="h-4 w-4" />
                        Cek Status Pesanan
                    </Link>
                </div>
            </section>

            <!-- Empty state -->
            <div
                v-if="sessions.length === 0"
                class="animate-fade-up-delay-2 mx-auto max-w-lg rounded-3xl border border-dashed border-stone-300 bg-white/80 p-12 text-center shadow-sm backdrop-blur"
            >
                <CalendarDays class="mx-auto mb-4 h-12 w-12 text-stone-300" />
                <h2 class="text-lg font-bold text-stone-800">Belum ada sesi yang dibuka</h2>
                <p class="mt-1.5 text-sm text-stone-500">
                    Nantikan jadwal sesi jastip berikutnya. Silakan cek kembali beberapa saat lagi.
                </p>
            </div>

            <!-- Session cards (horizontal swipe on mobile, grid on desktop) -->
            <section
                v-else
                class="animate-fade-up-delay-2 -mx-4 flex snap-x snap-mandatory gap-4 overflow-x-auto px-4 pb-4 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden sm:mx-0 sm:grid sm:gap-6 sm:overflow-visible sm:px-0 sm:pb-0"
                :class="sessions.length === 1 ? 'sm:mx-auto sm:max-w-lg sm:grid-cols-1' : 'sm:grid-cols-2'"
            >
                <article
                    v-for="(session, idx) in sessions"
                    :key="session.id"
                    :style="{ animationDelay: `${idx * 90}ms` }"
                    class="group relative flex w-[84vw] shrink-0 snap-center flex-col justify-between overflow-hidden rounded-3xl border p-6 backdrop-blur-md transition-all duration-300 sm:w-auto sm:shrink"
                    :class="
                        session.display_status === 'open'
                            ? 'border-stone-200/80 bg-white/90 shadow-xl shadow-stone-900/5 hover:-translate-y-1.5 hover:border-emerald-300 hover:shadow-2xl hover:shadow-emerald-500/15'
                            : 'border-stone-200 bg-stone-100/90 opacity-85 grayscale-[35%]'
                    "
                >
                    <!-- Top accent bar -->
                    <div
                        class="absolute inset-x-0 top-0 h-1.5"
                        :class="
                            session.display_status === 'open'
                                ? 'bg-gradient-to-r from-emerald-500 via-teal-400 to-amber-400'
                                : 'bg-stone-300'
                        "
                    />

                    <div class="space-y-5 pt-2">
                        <div class="flex items-start justify-between gap-3">
                            <div class="space-y-1">
                                <h2
                                    class="text-2xl font-extrabold tracking-tight transition-colors"
                                    :class="
                                        session.display_status === 'open'
                                            ? 'text-stone-900 group-hover:text-emerald-700'
                                            : 'text-stone-600'
                                    "
                                >
                                    {{ session.name }}
                                </h2>
                                <p v-if="session.description" class="text-sm text-stone-500">
                                    {{ session.description }}
                                </p>
                            </div>
                            <span
                                v-if="session.display_status === 'open'"
                                class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-700"
                            >
                                <span class="relative flex h-2 w-2">
                                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75" />
                                    <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500" />
                                </span>
                                Dibuka
                            </span>
                            <span
                                v-else-if="session.display_status === 'coming_soon'"
                                class="inline-flex shrink-0 items-center rounded-full bg-stone-200 px-3 py-1 text-xs font-bold text-stone-600"
                            >
                                Coming Soon
                            </span>
                            <span
                                v-else
                                class="inline-flex shrink-0 items-center rounded-full bg-stone-200 px-3 py-1 text-xs font-bold text-stone-600"
                            >
                                Ditutup
                            </span>
                        </div>

                        <div
                            class="space-y-2.5 rounded-2xl border p-4 text-sm"
                            :class="
                                session.display_status === 'open'
                                    ? 'border-stone-100 bg-stone-50/90'
                                    : 'border-stone-200/80 bg-stone-200/40'
                            "
                        >
                            <div v-if="session.order_start_at" class="flex items-center gap-3 text-stone-600">
                                <div
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl"
                                    :class="session.display_status === 'open' ? 'bg-teal-100 text-teal-600' : 'bg-stone-200 text-stone-500'"
                                >
                                    <Sparkles class="h-4 w-4" />
                                </div>
                                <div>
                                    <p class="text-[11px] font-medium uppercase tracking-wider text-stone-400">Open Order</p>
                                    <p class="font-semibold text-stone-800">{{ formatDateTime(session.order_start_at) }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 text-stone-600">
                                <div
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl"
                                    :class="session.display_status === 'open' ? 'bg-amber-100 text-amber-600' : 'bg-stone-200 text-stone-500'"
                                >
                                    <Clock class="h-4 w-4" />
                                </div>
                                <div>
                                    <p class="text-[11px] font-medium uppercase tracking-wider text-stone-400">Close Order</p>
                                    <p class="font-semibold text-stone-800">{{ formatDateTime(session.order_deadline_at) }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 text-stone-600">
                                <div
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl"
                                    :class="session.display_status === 'open' ? 'bg-emerald-100 text-emerald-600' : 'bg-stone-200 text-stone-500'"
                                >
                                    <CalendarDays class="h-4 w-4" />
                                </div>
                                <div>
                                    <p class="text-[11px] font-medium uppercase tracking-wider text-stone-400">Jadwal Ambil</p>
                                    <p class="font-semibold text-stone-800">{{ formatDateTime(session.scheduled_at) }}</p>
                                </div>
                            </div>
                            <div v-if="session.pickup_location" class="flex items-center gap-3 text-stone-600">
                                <div
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl"
                                    :class="session.display_status === 'open' ? 'bg-sky-100 text-sky-600' : 'bg-stone-200 text-stone-500'"
                                >
                                    <MapPin class="h-4 w-4" />
                                </div>
                                <div>
                                    <p class="text-[11px] font-medium uppercase tracking-wider text-stone-400">Tempat Pengambilan</p>
                                    <p class="font-semibold text-stone-800">{{ session.pickup_location }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 text-stone-600">
                                <div
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl"
                                    :class="session.display_status === 'open' ? 'bg-teal-100 text-teal-600' : 'bg-stone-200 text-stone-500'"
                                >
                                    <UtensilsCrossed class="h-4 w-4" />
                                </div>
                                <div>
                                    <p class="text-[11px] font-medium uppercase tracking-wider text-stone-400">Pilihan Menu</p>
                                    <p class="font-semibold text-stone-800">{{ session.menus_count }} menu siap dipesan</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <Link
                        v-if="session.display_status === 'open'"
                        :href="`/jastip/pesan/${session.id}`"
                        class="mt-6 flex w-full items-center justify-between rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-emerald-600/25 transition-all duration-300 hover:from-emerald-500 hover:to-teal-500 hover:shadow-xl hover:shadow-emerald-500/35 active:scale-[0.98]"
                    >
                        <span>Pesan Sekarang</span>
                        <ArrowRight class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" />
                    </Link>
                </article>
            </section>

            <!-- How it works strip -->
            <section class="animate-fade-up-delay-3 mx-auto max-w-4xl pt-6">
                <div class="mb-6 text-center">
                    <span class="text-[11px] font-bold uppercase tracking-[0.2em] text-emerald-700">
                        Cara Pemesanan
                    </span>
                    <h2 class="mt-1 text-xl font-extrabold tracking-tight text-stone-900 sm:text-2xl">
                        Cuma 3 Langkah Mudah
                    </h2>
                </div>

                <div class="relative grid gap-5 sm:grid-cols-3">
                    <!-- Connecting dashed line (desktop only) -->
                    <div
                        class="pointer-events-none absolute top-11 right-1/6 left-1/6 hidden border-t-2 border-dashed border-emerald-300/70 sm:block"
                        aria-hidden="true"
                    />

                    <!-- Step 1 -->
                    <div
                        class="group relative flex flex-col items-center rounded-3xl border border-stone-200/80 bg-white/85 p-6 text-center shadow-lg shadow-stone-900/5 backdrop-blur-md transition-all duration-300 hover:-translate-y-1.5 hover:border-emerald-300 hover:shadow-xl hover:shadow-emerald-500/15"
                    >
                        <span class="absolute top-3.5 right-4 font-mono text-xs font-bold text-stone-300 transition-colors group-hover:text-emerald-400">
                            01
                        </span>
                        <div class="relative mb-4">
                            <div
                                class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-lg shadow-emerald-500/30 transition-transform duration-300 group-hover:scale-110 group-hover:-rotate-3"
                            >
                                <ShoppingBag class="h-6 w-6" />
                            </div>
                        </div>
                        <h3 class="text-base font-extrabold text-stone-900">Pilih Sesi & Menu</h3>
                        <p class="mt-1.5 text-xs leading-relaxed text-stone-500">
                            Pilih jadwal sesi yang dibuka, lalu tentukan menu dan jumlah porsi favoritmu.
                        </p>
                    </div>

                    <!-- Step 2 -->
                    <div
                        class="group relative flex flex-col items-center rounded-3xl border border-stone-200/80 bg-white/85 p-6 text-center shadow-lg shadow-stone-900/5 backdrop-blur-md transition-all duration-300 hover:-translate-y-1.5 hover:border-amber-300 hover:shadow-xl hover:shadow-amber-500/15"
                    >
                        <span class="absolute top-3.5 right-4 font-mono text-xs font-bold text-stone-300 transition-colors group-hover:text-amber-400">
                            02
                        </span>
                        <div class="relative mb-4">
                            <div
                                class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 text-white shadow-lg shadow-amber-500/30 transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3"
                            >
                                <Upload class="h-6 w-6" />
                            </div>
                        </div>
                        <h3 class="text-base font-extrabold text-stone-900">Bayar & Upload Bukti</h3>
                        <p class="mt-1.5 text-xs leading-relaxed text-stone-500">
                            Transfer sesuai total pesanan, lalu unggah bukti bayar di formulir checkout.
                        </p>
                    </div>

                    <!-- Step 3 -->
                    <div
                        class="group relative flex flex-col items-center rounded-3xl border border-stone-200/80 bg-white/85 p-6 text-center shadow-lg shadow-stone-900/5 backdrop-blur-md transition-all duration-300 hover:-translate-y-1.5 hover:border-teal-300 hover:shadow-xl hover:shadow-teal-500/15"
                    >
                        <span class="absolute top-3.5 right-4 font-mono text-xs font-bold text-stone-300 transition-colors group-hover:text-teal-400">
                            03
                        </span>
                        <div class="relative mb-4">
                            <div
                                class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-teal-500 to-cyan-600 text-white shadow-lg shadow-teal-500/30 transition-transform duration-300 group-hover:scale-110 group-hover:-rotate-3"
                            >
                                <CheckCircle2 class="h-6 w-6" />
                            </div>
                        </div>
                        <h3 class="text-base font-extrabold text-stone-900">Ambil Pesanan</h3>
                        <p class="mt-1.5 text-xs leading-relaxed text-stone-500">
                            Tunjukkan nomor pesanan saat jadwal pengambilan di lokasi penjual.
                        </p>
                    </div>
                </div>
            </section>
        </main>

        <footer class="relative z-10 mt-auto border-t border-stone-200/70 bg-white/50 py-6 text-center text-xs text-stone-500 backdrop-blur">
            © 2027 <span class="font-bold text-stone-700">ANAS WEB DEV</span>. All rights reserved.
        </footer>
    </div>
</template>

<style scoped>
.bg-grid {
    background-image:
        linear-gradient(to right, rgba(28, 25, 23, 0.04) 1px, transparent 1px),
        linear-gradient(to bottom, rgba(28, 25, 23, 0.04) 1px, transparent 1px);
    background-size: 36px 36px;
}

@keyframes navFloat {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-3px); }
}

.nav-float {
    animation: navFloat 5s ease-in-out infinite;
}

.nav-float:hover {
    animation-play-state: paused;
}

@keyframes floatSlow {
    0%, 100% { transform: translate(0px, 0px) scale(1); }
    50% { transform: translate(24px, -20px) scale(1.06); }
}

.blob-1 { animation: floatSlow 12s ease-in-out infinite; }
.blob-2 { animation: floatSlow 15s ease-in-out infinite reverse; }
.blob-3 { animation: floatSlow 18s ease-in-out infinite 2s; }

@keyframes fadeUp {
    from {
        opacity: 0;
        transform: translateY(18px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-fade-up {
    animation: fadeUp 0.6s cubic-bezier(0.22, 1, 0.36, 1) both;
}
.animate-fade-up-delay-1 {
    animation: fadeUp 0.7s cubic-bezier(0.22, 1, 0.36, 1) 0.08s both;
}
.animate-fade-up-delay-2 {
    animation: fadeUp 0.75s cubic-bezier(0.22, 1, 0.36, 1) 0.16s both;
}
.animate-fade-up-delay-3 {
    animation: fadeUp 0.8s cubic-bezier(0.22, 1, 0.36, 1) 0.24s both;
}
</style>
