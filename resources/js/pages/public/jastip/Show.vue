<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CalendarDays,
    Clock,
    Copy,
    CreditCard,
    Download,
    MapPin,
    Minus,
    Plus,
    QrCode,
    ShoppingBag,
    Upload,
    UtensilsCrossed,
} from '@lucide/vue';
import { computed, reactive } from 'vue';
import { toast } from 'vue-sonner';
import InputError from '@/components/InputError.vue';

interface SessionMenu {
    id: number;
    name: string;
    image_url: string | null;
    price: number;
    is_stock_limited: boolean;
    stock_quantity: number | null;
    is_available: boolean;
}

interface JastipSession {
    id: number;
    name: string;
    scheduled_at: string;
    order_deadline_at: string;
    description: string | null;
    menus: SessionMenu[];
}

interface PaymentSetting {
    id: number;
    name: string;
    type: 'bank' | 'qris';
    account_number: string | null;
    account_holder: string | null;
    qris_image_url: string | null;
}

const props = defineProps<{
    session: JastipSession;
    paymentSettings: PaymentSetting[];
}>();

const copyAccountNumber = async (number: string) => {
    await navigator.clipboard.writeText(number);
    toast.success('Nomor rekening berhasil disalin!');
};

const quantities = reactive<Record<number, number>>({});
for (const menu of props.session.menus) {
    quantities[menu.id] = 0;
}

const form = useForm({
    customer_name: '',
    customer_whatsapp: '',
    customer_address: '',
    notes: '',
    website: '',
    proof: null as File | null,
    items: [] as Array<{ session_menu_id: number; quantity: number }>,
});

const formatCurrency = (amount: number): string => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount);
};

const formatDateTime = (value: string): string => {
    return `${new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    }).format(new Date(value))} WIB`;
};

const maxStock = (menu: SessionMenu): number => {
    if (!menu.is_stock_limited) {
        return 999;
    }
    return menu.stock_quantity ?? 0;
};

const increment = (menu: SessionMenu) => {
    const current = quantities[menu.id] ?? 0;
    if (current < maxStock(menu)) {
        quantities[menu.id] = current + 1;
    }
};

const decrement = (menu: SessionMenu) => {
    const current = quantities[menu.id] ?? 0;
    if (current > 0) {
        quantities[menu.id] = current - 1;
    }
};

const selectedItems = computed(() => {
    return props.session.menus
        .filter((menu) => (quantities[menu.id] ?? 0) > 0)
        .map((menu) => ({
            menu,
            quantity: quantities[menu.id] ?? 0,
            subtotal: menu.price * (quantities[menu.id] ?? 0),
        }));
});

const totalQuantity = computed(() => {
    return selectedItems.value.reduce((sum, item) => sum + item.quantity, 0);
});

const totalAmount = computed(() => {
    return selectedItems.value.reduce((sum, item) => sum + item.subtotal, 0);
});

const handleFileChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    form.proof = target.files?.[0] ?? null;
};

const scrollToCheckout = () => {
    document.getElementById('checkout-section')?.scrollIntoView({ behavior: 'smooth' });
};

const submit = () => {
    form.items = selectedItems.value.map((item) => ({
        session_menu_id: item.menu.id,
        quantity: item.quantity,
    }));

    if (form.items.length === 0) {
        toast.error('Pilih minimal satu menu terlebih dahulu.');
        return;
    }

    form.post(`/jastip/pesan/${props.session.id}`, {
        forceFormData: true,
        onError: () => {
            toast.error('Gagal mengirim pesanan. Periksa kembali isian dan bukti transfer.');
        },
    });
};
</script>

<template>
    <div class="relative flex min-h-screen w-full flex-col overflow-x-hidden bg-[#FAF9F6] text-stone-900">
        <Head :title="`Pesan - ${session.name}`" />

        <!-- Sticky header -->
        <header class="sticky top-0 z-30 border-b border-stone-200/70 bg-[#FAF9F6]/85 backdrop-blur-xl">
            <div class="mx-auto flex w-full max-w-4xl items-center justify-between gap-2 px-4 py-3 sm:px-6">
                <Link
                    href="/"
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2 py-1 text-sm font-semibold text-stone-700 transition hover:bg-stone-100 hover:text-stone-950"
                >
                    <ArrowLeft class="h-4 w-4" />
                    <span>Kembali</span>
                </Link>

                <div class="flex min-w-0 items-center gap-1.5 text-xs font-bold text-emerald-700">
                    <ShoppingBag class="h-4 w-4 shrink-0" />
                    <span class="truncate">{{ session.name }}</span>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-4xl flex-1 space-y-5 px-4 pt-5 pb-28 sm:px-6 sm:pt-8 lg:pb-12">
            <!-- Session Info Banner -->
            <section class="w-full rounded-3xl border border-stone-200/80 bg-white p-4 shadow-sm sm:p-6">
                <div class="space-y-1.5">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-0.5 text-xs font-bold text-emerald-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse" />
                        Dibuka
                    </span>
                    <h1 class="text-xl font-extrabold tracking-tight text-stone-900 sm:text-3xl">
                        {{ session.name }}
                    </h1>
                    <p v-if="session.description" class="text-sm text-stone-500">
                        {{ session.description }}
                    </p>
                </div>

                <div class="mt-3.5 flex flex-wrap gap-2 text-xs">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 font-medium text-amber-800">
                        <Clock class="h-3.5 w-3.5 shrink-0 text-amber-600" />
                        Batas: {{ formatDateTime(session.order_deadline_at) }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 font-medium text-emerald-800">
                        <CalendarDays class="h-3.5 w-3.5 shrink-0 text-emerald-600" />
                        Ambil: {{ formatDateTime(session.scheduled_at) }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-stone-100 px-3 py-1 font-medium text-stone-700">
                        <MapPin class="h-3.5 w-3.5 shrink-0 text-stone-500" />
                        Pickup di lokasi penjual
                    </span>
                </div>
            </section>

            <form class="grid w-full gap-6 lg:grid-cols-5" @submit.prevent="submit">
                <!-- Honeypot anti-bot field (hidden from real users) -->
                <div class="pointer-events-none absolute -left-[9999px] h-0 w-0 overflow-hidden opacity-0" aria-hidden="true">
                    <label for="website">Website</label>
                    <input id="website" v-model="form.website" type="text" name="website" tabindex="-1" autocomplete="off" />
                </div>
                <!-- Menu List -->
                <section class="w-full min-w-0 space-y-3 lg:col-span-3">
                    <div class="flex items-center justify-between px-1">
                        <h2 class="text-base font-extrabold text-stone-900 sm:text-lg">1. Pilih Menu</h2>
                        <span class="text-xs font-medium text-stone-500">{{ session.menus.length }} menu</span>
                    </div>
                    <InputError :message="form.errors.items" />

                    <div class="grid grid-cols-2 gap-3 sm:gap-4">
                        <article
                            v-for="menu in session.menus"
                            :key="menu.id"
                            class="group flex flex-col overflow-hidden rounded-2xl border bg-white shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
                            :class="(quantities[menu.id] ?? 0) > 0 ? 'border-emerald-400 ring-2 ring-emerald-500/15' : 'border-stone-200/80'"
                        >
                            <!-- Prominent Product Image -->
                            <div class="relative aspect-[4/3] w-full overflow-hidden bg-stone-100">
                                <img
                                    v-if="menu.image_url"
                                    :src="menu.image_url"
                                    :alt="menu.name"
                                    class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                                />
                                <div
                                    v-else
                                    class="flex h-full w-full items-center justify-center bg-gradient-to-br from-stone-100 to-stone-200/70 text-stone-400"
                                >
                                    <UtensilsCrossed class="h-8 w-8" />
                                </div>

                                <span
                                    v-if="menu.is_stock_limited"
                                    class="absolute top-2 left-2 rounded-full bg-amber-500/95 px-2 py-0.5 text-[10px] font-bold text-white shadow-xs backdrop-blur-xs"
                                >
                                    Sisa {{ menu.stock_quantity ?? 0 }}
                                </span>

                                <span
                                    v-if="(quantities[menu.id] ?? 0) > 0"
                                    class="absolute top-2 right-2 flex h-6 min-w-6 items-center justify-center rounded-full bg-emerald-600 px-1.5 text-[11px] font-extrabold text-white shadow-sm"
                                >
                                    {{ quantities[menu.id] }}
                                </span>
                            </div>

                            <!-- Card Body -->
                            <div class="flex flex-1 flex-col justify-between gap-2.5 p-3">
                                <div>
                                    <p class="line-clamp-2 text-sm font-bold leading-snug text-stone-900">
                                        {{ menu.name }}
                                    </p>
                                    <p class="mt-0.5 text-sm font-extrabold text-emerald-700">
                                        {{ formatCurrency(menu.price) }}
                                    </p>
                                </div>

                                <!-- Full-width Add button / Qty stepper -->
                                <button
                                    v-if="(quantities[menu.id] ?? 0) === 0"
                                    type="button"
                                    class="flex w-full items-center justify-center gap-1 rounded-xl border border-emerald-200 bg-emerald-50 py-2 text-xs font-bold text-emerald-700 transition hover:bg-emerald-600 hover:text-white active:scale-[0.98] disabled:opacity-40"
                                    :disabled="maxStock(menu) === 0"
                                    @click="increment(menu)"
                                >
                                    <Plus class="h-3.5 w-3.5" />
                                    <span>{{ maxStock(menu) === 0 ? 'Habis' : 'Tambah' }}</span>
                                </button>

                                <div
                                    v-else
                                    class="flex w-full items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 p-1"
                                >
                                    <button
                                        type="button"
                                        class="flex h-7 w-7 items-center justify-center rounded-lg bg-white text-stone-700 shadow-xs transition hover:bg-stone-100"
                                        @click="decrement(menu)"
                                    >
                                        <Minus class="h-3.5 w-3.5" />
                                    </button>
                                    <span class="text-xs font-extrabold text-emerald-900">
                                        {{ quantities[menu.id] }}
                                    </span>
                                    <button
                                        type="button"
                                        class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-600 text-white shadow-xs transition hover:bg-emerald-500 disabled:opacity-40"
                                        :disabled="(quantities[menu.id] ?? 0) >= maxStock(menu)"
                                        @click="increment(menu)"
                                    >
                                        <Plus class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>
                        </article>
                    </div>
                </section>

                <!-- Checkout Card -->
                <div id="checkout-section" class="w-full min-w-0 lg:col-span-2">
                    <section class="w-full space-y-4 rounded-3xl border border-stone-200/80 bg-white p-5 shadow-sm lg:sticky lg:top-20">
                        <h2 class="text-base font-extrabold text-stone-900 sm:text-lg">2. Data & Pembayaran</h2>

                        <div class="space-y-1.5">
                            <label for="customer_name" class="block text-xs font-bold text-stone-700">
                                Nama Lengkap
                            </label>
                            <input
                                id="customer_name"
                                v-model="form.customer_name"
                                type="text"
                                placeholder="Nama lengkap kamu"
                                required
                                class="block w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm text-stone-900 shadow-xs transition placeholder:text-stone-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                            />
                            <InputError :message="form.errors.customer_name" />
                        </div>

                        <div class="space-y-1.5">
                            <label for="customer_whatsapp" class="block text-xs font-bold text-stone-700">
                                Nomor WhatsApp Aktif
                            </label>
                            <input
                                id="customer_whatsapp"
                                v-model="form.customer_whatsapp"
                                type="tel"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                placeholder="0812xxxxxxxx"
                                required
                                class="block w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm text-stone-900 shadow-xs transition placeholder:text-stone-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                @input="form.customer_whatsapp = form.customer_whatsapp.replace(/\D/g, '')"
                            />
                            <InputError :message="form.errors.customer_whatsapp" />
                        </div>

                        <div class="space-y-1.5">
                            <label for="customer_address" class="block text-xs font-bold text-stone-700">
                                Alamat Lengkap
                            </label>
                            <textarea
                                id="customer_address"
                                v-model="form.customer_address"
                                rows="2"
                                placeholder="Jalan, RT/RW, desa/kelurahan, kecamatan..."
                                required
                                class="block w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm text-stone-900 shadow-xs transition placeholder:text-stone-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                            />
                            <InputError :message="form.errors.customer_address" />
                        </div>

                        <div class="space-y-1.5">
                            <label for="notes" class="block text-xs font-bold text-stone-700">
                                Catatan (Opsional)
                            </label>
                            <input
                                id="notes"
                                v-model="form.notes"
                                type="text"
                                placeholder="Contoh: tidak pedas, sambal pisah"
                                class="block w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm text-stone-900 shadow-xs transition placeholder:text-stone-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                            />
                            <InputError :message="form.errors.notes" />
                        </div>

                        <div
                            v-if="selectedItems.length > 0"
                            class="space-y-1.5 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-3.5 text-sm"
                        >
                            <div
                                v-for="item in selectedItems"
                                :key="item.menu.id"
                                class="flex justify-between gap-2 text-stone-700"
                            >
                                <span class="truncate">{{ item.menu.name }} × {{ item.quantity }}</span>
                                <span class="shrink-0 font-semibold">{{ formatCurrency(item.subtotal) }}</span>
                            </div>
                            <div class="flex justify-between border-t border-emerald-200 pt-2 text-base font-extrabold text-emerald-900">
                                <span>Total</span>
                                <span>{{ formatCurrency(totalAmount) }}</span>
                            </div>
                        </div>

                        <!-- Payment Info (Bank / QRIS) -->
                        <div v-if="paymentSettings.length > 0" class="space-y-2.5">
                            <p class="text-xs font-bold text-stone-700">Tujuan Pembayaran</p>
                            <div
                                v-for="option in paymentSettings"
                                :key="option.id"
                                class="rounded-2xl border border-stone-200 bg-stone-50 p-3.5"
                            >
                                <div v-if="option.type === 'bank'" class="flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="inline-flex items-center gap-1.5 text-xs font-bold text-stone-600">
                                            <CreditCard class="h-3.5 w-3.5 text-emerald-600" />
                                            {{ option.name }}
                                        </p>
                                        <p class="mt-0.5 font-mono text-base font-extrabold tracking-wide text-stone-900">
                                            {{ option.account_number }}
                                        </p>
                                        <p class="text-[11px] text-stone-500">a.n. {{ option.account_holder }}</p>
                                    </div>
                                    <button
                                        v-if="option.account_number"
                                        type="button"
                                        class="inline-flex shrink-0 items-center gap-1 rounded-xl border border-emerald-200 bg-white px-2.5 py-1.5 text-xs font-bold text-emerald-700 shadow-xs transition hover:bg-emerald-50"
                                        @click="copyAccountNumber(option.account_number)"
                                    >
                                        <Copy class="h-3.5 w-3.5" />
                                        Salin
                                    </button>
                                </div>

                                <div v-else class="space-y-2.5 text-center">
                                    <p class="inline-flex items-center gap-1.5 text-xs font-bold text-stone-700">
                                        <QrCode class="h-3.5 w-3.5 text-emerald-600" />
                                        {{ option.name }}
                                    </p>
                                    <img
                                        v-if="option.qris_image_url"
                                        :src="option.qris_image_url"
                                        :alt="option.name"
                                        class="mx-auto max-h-56 w-auto rounded-xl border border-stone-200 bg-white p-2"
                                    />
                                    <a
                                        v-if="option.qris_image_url"
                                        :href="`/jastip/qris/${option.id}/download`"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-white px-3.5 py-1.5 text-xs font-bold text-emerald-700 shadow-xs transition hover:bg-emerald-50"
                                    >
                                        <Download class="h-3.5 w-3.5" />
                                        Download QRIS (.jpg)
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label for="proof" class="inline-flex items-center gap-1.5 text-xs font-bold text-stone-700">
                                <Upload class="h-4 w-4 text-emerald-600" />
                                Bukti Transfer (Wajib)
                            </label>
                            <input
                                id="proof"
                                type="file"
                                accept=".jpg,.jpeg,.png,.pdf"
                                required
                                class="block w-full rounded-xl border border-dashed border-stone-300 bg-stone-50 px-3 py-2 text-xs text-stone-700 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-emerald-500"
                                @change="handleFileChange"
                            />
                            <p class="text-[11px] text-stone-500">
                                Format JPG, PNG, atau PDF (maks 5 MB). Pembayaran penuh di awal.
                            </p>
                            <InputError :message="form.errors.proof" />
                        </div>

                        <button
                            type="submit"
                            class="flex w-full items-center justify-center rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-emerald-600/25 transition hover:from-emerald-500 hover:to-teal-500 active:scale-[0.98] disabled:opacity-50"
                            :disabled="form.processing || selectedItems.length === 0"
                        >
                            {{ form.processing ? 'Mengirim...' : `Kirim Pesanan (${formatCurrency(totalAmount)})` }}
                        </button>
                    </section>
                </div>
            </form>
        </main>

        <footer class="mt-auto border-t border-stone-200/70 bg-white/50 py-6 text-center text-xs text-stone-500">
            © 2027 <span class="font-bold text-stone-700">ANAS WEB DEV</span>. All rights reserved.
        </footer>

        <!-- Mobile sticky summary bar -->
        <div
            v-if="selectedItems.length > 0"
            class="fixed inset-x-0 bottom-0 z-40 border-t border-stone-200 bg-white/95 p-3 shadow-2xl backdrop-blur-lg lg:hidden"
        >
            <div class="mx-auto flex max-w-4xl items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] font-medium text-stone-500">{{ totalQuantity }} item dipilih</p>
                    <p class="text-base font-extrabold text-stone-900">{{ formatCurrency(totalAmount) }}</p>
                </div>
                <button
                    type="button"
                    class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white shadow-md shadow-emerald-600/20"
                    @click="scrollToCheckout"
                >
                    Lanjut Bayar
                </button>
            </div>
        </div>
    </div>
</template>
