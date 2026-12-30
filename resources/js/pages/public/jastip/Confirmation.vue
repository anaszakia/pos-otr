<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CheckCircle2, Clock, Download, ShoppingBag } from '@lucide/vue';

interface OrderItem {
    id: number;
    item_name: string;
    unit_price: number;
    quantity: number;
    subtotal: number;
}

interface Order {
    id: number;
    order_number: string;
    customer_name: string;
    customer_whatsapp: string | null;
    total_amount: number;
    status: string;
    ordered_at: string;
    notes: string | null;
    session?: {
        id: number;
        name: string;
        scheduled_at: string;
    } | null;
    items: OrderItem[];
}

const props = defineProps<{
    order: Order;
}>();

const formatCurrency = (amount: number): string => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount);
};

const formatDateTime = (value: string): string => {
    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    }).format(new Date(value));
};
</script>

<template>
    <div class="min-h-screen overflow-x-hidden bg-[#FAF9F6] px-4 py-10 text-stone-900 sm:py-16">
        <Head :title="`Konfirmasi Pesanan ${order.order_number}`" />

        <div class="mx-auto max-w-xl space-y-5">
            <div class="rounded-3xl border border-stone-200/80 bg-white p-6 text-center shadow-xl shadow-stone-900/5 sm:p-8">
                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                    <CheckCircle2 class="h-9 w-9" />
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight text-stone-900 sm:text-3xl">
                    Pesanan Diterima!
                </h1>
                <p class="mt-1.5 text-sm text-stone-500">
                    Simpan nomor pesanan ini sebagai referensi saat mengambil pesanan.
                </p>

                <div class="mt-5 inline-flex max-w-full flex-col items-center rounded-2xl border border-stone-200 bg-stone-50 px-6 py-3.5">
                    <span class="text-[11px] font-medium uppercase tracking-wider text-stone-400">Nomor Pesanan</span>
                    <span class="break-all font-mono text-lg font-extrabold tracking-wider text-stone-900 sm:text-xl">
                        {{ order.order_number }}
                    </span>
                </div>

                <div class="mt-4 flex justify-center">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3.5 py-1 text-xs font-bold text-amber-800">
                        <Clock class="h-3.5 w-3.5" />
                        Menunggu Verifikasi Pembayaran
                    </span>
                </div>
            </div>

            <div class="space-y-4 rounded-3xl border border-stone-200/80 bg-white p-6 shadow-sm">
                <div class="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <span class="text-xs text-stone-400">Pemesan</span>
                        <p class="font-semibold text-stone-900">{{ order.customer_name }}</p>
                    </div>
                    <div v-if="order.customer_whatsapp">
                        <span class="text-xs text-stone-400">WhatsApp</span>
                        <p class="font-semibold text-stone-900">{{ order.customer_whatsapp }}</p>
                    </div>
                    <div v-if="order.session">
                        <span class="text-xs text-stone-400">Sesi</span>
                        <p class="font-semibold text-stone-900">{{ order.session.name }}</p>
                    </div>
                    <div>
                        <span class="text-xs text-stone-400">Waktu Order</span>
                        <p class="font-semibold text-stone-900">{{ formatDateTime(order.ordered_at) }}</p>
                    </div>
                </div>

                <div class="space-y-2 border-t border-stone-100 pt-4 text-sm">
                    <h2 class="font-bold text-stone-900">Rincian Item</h2>
                    <div v-for="item in order.items" :key="item.id" class="flex justify-between gap-2 text-stone-700">
                        <span class="truncate">{{ item.item_name }} × {{ item.quantity }}</span>
                        <span class="shrink-0 font-medium">{{ formatCurrency(item.subtotal) }}</span>
                    </div>
                    <div class="flex justify-between border-t border-stone-100 pt-2.5 text-base font-extrabold text-emerald-800">
                        <span>Total</span>
                        <span>{{ formatCurrency(order.total_amount) }}</span>
                    </div>
                </div>

                <p v-if="order.notes" class="border-t border-stone-100 pt-3 text-sm text-stone-500">
                    Catatan: {{ order.notes }}
                </p>

                <div class="space-y-2.5 pt-2">
                    <a
                        :href="`/jastip/konfirmasi/${order.order_number}/bukti`"
                        class="flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-emerald-600/20 transition hover:from-emerald-500 hover:to-teal-500 active:scale-[0.98]"
                    >
                        <Download class="h-4 w-4" />
                        Download Bukti Pesanan (PDF)
                    </a>

                    <Link
                        href="/"
                        class="flex w-full items-center justify-center gap-2 rounded-2xl border border-stone-200 bg-stone-50 px-5 py-3 text-sm font-bold text-stone-800 transition hover:bg-stone-100"
                    >
                        <ShoppingBag class="h-4 w-4" />
                        Kembali ke Daftar Sesi
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
