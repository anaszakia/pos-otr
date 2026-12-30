<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    CalendarDays,
    Clock,
    Receipt,
    ShoppingBag,
    TrendingUp,
    UtensilsCrossed,
    Wallet,
} from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

interface Summary {
    totalRevenue: number;
    paidOrdersCount: number;
    pendingVerificationCount: number;
    openSessionsCount: number;
}

interface TopMenu {
    name: string;
    total_qty: number;
    total_revenue: number;
}

interface SessionStat {
    id: number;
    name: string;
    display_status: 'open' | 'coming_soon' | 'closed';
    scheduled_at: string;
    paid_orders_count: number;
    pending_orders_count: number;
    revenue: number | null;
}

interface RecentOrder {
    id: number;
    order_number: string;
    source: 'jastip' | 'on_spot';
    customer_name: string;
    total_amount: number;
    status: string;
    ordered_at: string;
    session?: { id: number; name: string } | null;
}

const props = defineProps<{
    summary: Summary;
    topMenus: TopMenu[];
    sessionStats: SessionStat[];
    recentOrders: RecentOrder[];
}>();

const page = usePage();
const userName = computed(() => (page.props.auth as { user?: { name?: string } })?.user?.name ?? 'Admin');

const maxMenuQty = computed(() => {
    return Math.max(1, ...props.topMenus.map((m) => m.total_qty));
});

const statusLabels: Record<string, string> = {
    pending_payment: 'Menunggu Pembayaran',
    pending_verification: 'Menunggu Verifikasi',
    paid: 'Dibayar',
    processing: 'Diproses',
    ready_for_pickup: 'Siap Diserahkan',
    completed: 'Selesai',
    payment_rejected: 'Ditolak',
    cancelled: 'Dibatalkan',
};

const statusVariant = (status: string): 'default' | 'secondary' | 'destructive' => {
    if (status === 'cancelled' || status === 'payment_rejected') {
        return 'destructive';
    }
    if (status === 'paid' || status === 'ready_for_pickup' || status === 'completed') {
        return 'default';
    }
    return 'secondary';
};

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
    <div class="space-y-6 p-6">
        <Head title="Dashboard Penjualan" />

        <!-- Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-medium text-muted-foreground">Ringkasan Penjualan & Operasional</p>
                <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Halo, {{ userName }}</h1>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button variant="outline" as-child>
                    <Link href="/jastip-sessions">
                        <CalendarDays class="mr-2 h-4 w-4" />
                        Sesi Jastip
                    </Link>
                </Button>
                <Button as-child>
                    <Link href="/on-spot">
                        <Receipt class="mr-2 h-4 w-4" />
                        Kasir On the Spot
                    </Link>
                </Button>
            </div>
        </div>

        <!-- KPI Cards -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-emerald-600 dark:text-emerald-400">Total Pendapatan</p>
                    <Wallet class="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                </div>
                <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-700 dark:text-emerald-300">
                    {{ formatCurrency(summary.totalRevenue) }}
                </p>
                <p class="mt-1 text-xs text-muted-foreground">Dari pesanan terverifikasi & selesai</p>
            </div>

            <div class="rounded-xl border bg-card p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-muted-foreground">Pesanan Terbayar</p>
                    <ShoppingBag class="h-4 w-4 text-primary" />
                </div>
                <p class="mt-2 text-2xl font-bold tracking-tight">{{ summary.paidOrdersCount }}</p>
                <Link href="/orders" class="mt-1 inline-flex items-center text-xs text-primary hover:underline">
                    Kelola pesanan <ArrowUpRight class="ml-0.5 h-3 w-3" />
                </Link>
            </div>

            <div
                class="rounded-xl border p-5 shadow-xs"
                :class="summary.pendingVerificationCount > 0 ? 'border-amber-500/40 bg-amber-500/10' : 'bg-card'"
            >
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium" :class="summary.pendingVerificationCount > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-muted-foreground'">
                        Menunggu Verifikasi
                    </p>
                    <Clock class="h-4 w-4" :class="summary.pendingVerificationCount > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-muted-foreground'" />
                </div>
                <p class="mt-2 text-2xl font-bold tracking-tight">{{ summary.pendingVerificationCount }}</p>
                <Link href="/orders" class="mt-1 inline-flex items-center text-xs text-muted-foreground hover:text-foreground">
                    Periksa bukti bayar <ArrowUpRight class="ml-0.5 h-3 w-3" />
                </Link>
            </div>

            <div class="rounded-xl border bg-card p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-muted-foreground">Sesi Sedang Buka</p>
                    <TrendingUp class="h-4 w-4 text-primary" />
                </div>
                <p class="mt-2 text-2xl font-bold tracking-tight">{{ summary.openSessionsCount }}</p>
                <Link href="/jastip-sessions" class="mt-1 inline-flex items-center text-xs text-primary hover:underline">
                    Atur sesi <ArrowUpRight class="ml-0.5 h-3 w-3" />
                </Link>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Session Revenue -->
            <section class="space-y-4 rounded-xl border bg-card p-5 lg:col-span-2">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-semibold">Pendapatan per Sesi</h2>
                        <p class="text-xs text-muted-foreground">Klik sesi untuk langsung membuka daftar pesanan & statistik menunya.</p>
                    </div>
                    <Link href="/orders" class="text-xs font-medium text-primary hover:underline">Lihat semua</Link>
                </div>

                <div v-if="sessionStats.length === 0" class="py-8 text-center text-sm text-muted-foreground">
                    Belum ada sesi jastip yang tercatat.
                </div>

                <div v-else class="divide-y">
                    <Link
                        v-for="session in sessionStats"
                        :key="session.id"
                        :href="`/orders?session_id=${session.id}`"
                        class="flex items-center justify-between gap-4 py-3 transition hover:bg-muted/30"
                    >
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-semibold">{{ session.name }}</p>
                                <Badge :variant="session.display_status === 'open' ? 'default' : session.display_status === 'closed' ? 'destructive' : 'secondary'">
                                    {{ session.display_status === 'open' ? 'Dibuka' : session.display_status === 'coming_soon' ? 'Coming Soon' : 'Ditutup' }}
                                </Badge>
                            </div>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                {{ session.paid_orders_count }} terbayar
                                <span v-if="session.pending_orders_count > 0" class="text-amber-600 dark:text-amber-400">
                                    · {{ session.pending_orders_count }} menunggu verifikasi
                                </span>
                            </p>
                        </div>
                        <p class="shrink-0 font-semibold text-emerald-600 dark:text-emerald-400">
                            {{ formatCurrency(Number(session.revenue ?? 0)) }}
                        </p>
                    </Link>
                </div>
            </section>

            <!-- Top Selling Menus -->
            <section class="space-y-4 rounded-xl border bg-card p-5">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold">Menu Terlaris</h2>
                    <UtensilsCrossed class="h-4 w-4 text-muted-foreground" />
                </div>

                <div v-if="topMenus.length === 0" class="py-8 text-center text-sm text-muted-foreground">
                    Belum ada data penjualan menu.
                </div>

                <div v-else class="space-y-3.5">
                    <div v-for="menu in topMenus" :key="menu.name" class="space-y-1.5">
                        <div class="flex items-center justify-between text-sm">
                            <span class="truncate font-medium">{{ menu.name }}</span>
                            <span class="shrink-0 text-xs font-semibold text-muted-foreground">{{ menu.total_qty }} porsi</span>
                        </div>
                        <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                            <div
                                class="h-full rounded-full bg-emerald-500 transition-all"
                                :style="{ width: `${(menu.total_qty / maxMenuQty) * 100}%` }"
                            />
                        </div>
                        <p class="text-[11px] text-muted-foreground">{{ formatCurrency(menu.total_revenue) }}</p>
                    </div>
                </div>
            </section>
        </div>

        <!-- Recent Orders -->
        <section class="overflow-hidden rounded-xl border bg-card">
            <div class="flex items-center justify-between border-b p-5">
                <h2 class="text-lg font-semibold">Pesanan Terbaru</h2>
                <Link href="/orders" class="text-xs font-medium text-primary hover:underline">Lihat semua →</Link>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">No. Pesanan</th>
                            <th class="px-4 py-3 font-medium">Pembeli</th>
                            <th class="px-4 py-3 font-medium">Sesi</th>
                            <th class="px-4 py-3 font-medium">Total</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 font-medium">Waktu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-if="recentOrders.length === 0">
                            <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">Belum ada pesanan masuk.</td>
                        </tr>
                        <tr v-for="order in recentOrders" :key="order.id" class="hover:bg-muted/30">
                            <td class="px-4 py-3 font-mono font-medium">
                                <Link :href="`/orders/${order.id}`" class="hover:underline">{{ order.order_number }}</Link>
                            </td>
                            <td class="px-4 py-3">{{ order.customer_name }}</td>
                            <td class="px-4 py-3 text-muted-foreground">{{ order.session?.name ?? '-' }}</td>
                            <td class="px-4 py-3 font-medium">{{ formatCurrency(order.total_amount) }}</td>
                            <td class="px-4 py-3">
                                <Badge :variant="statusVariant(order.status)">{{ statusLabels[order.status] ?? order.status }}</Badge>
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">{{ formatDateTime(order.ordered_at) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
