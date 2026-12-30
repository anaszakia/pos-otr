<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarDays, ChevronRight, ShoppingBag } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';

interface SessionOption {
    id: number;
    name: string;
    status: 'draft' | 'open' | 'closed';
    display_status: 'open' | 'coming_soon' | 'closed';
    scheduled_at: string;
    orders_count: number;
}

defineProps<{
    sessions: SessionOption[];
}>();

const statusLabel = (session: SessionOption): string => {
    if (session.display_status === 'open') {
        return 'Dibuka';
    }
    if (session.display_status === 'coming_soon') {
        return session.status === 'draft' ? 'Draf' : 'Coming Soon';
    }
    return 'Ditutup';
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
        <Head title="Pesanan & Verifikasi — Pilih Sesi" />

        <div>
            <h1 class="text-2xl font-bold tracking-tight">Pesanan & Verifikasi</h1>
            <p class="text-sm text-muted-foreground">
                Pilih sesi terlebih dahulu untuk melihat daftar pesanan dan verifikasi bukti pembayaran.
            </p>
        </div>

        <div
            v-if="sessions.length === 0"
            class="rounded-lg border bg-card p-10 text-center text-muted-foreground"
        >
            <ShoppingBag class="mx-auto mb-3 h-10 w-10 opacity-40" />
            <p class="font-medium text-foreground">Belum ada sesi jastip</p>
            <p class="mt-1 text-sm">Buat sesi jastip terlebih dahulu di menu Sesi Jastip.</p>
        </div>

        <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Link
                v-for="session in sessions"
                :key="session.id"
                :href="`/orders?session_id=${session.id}`"
                class="group flex items-center justify-between gap-4 rounded-xl border bg-card p-5 shadow-xs transition hover:border-primary/50"
            >
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-semibold">{{ session.name }}</h2>
                        <Badge :variant="session.display_status === 'open' ? 'default' : session.display_status === 'closed' ? 'destructive' : 'secondary'">
                            {{ statusLabel(session) }}
                        </Badge>
                    </div>
                    <p class="inline-flex items-center gap-1.5 text-xs text-muted-foreground">
                        <CalendarDays class="h-3.5 w-3.5" />
                        {{ formatDateTime(session.scheduled_at) }}
                    </p>
                    <p class="text-xs font-medium text-foreground/80">
                        {{ session.orders_count }} pesanan
                    </p>
                </div>
                <ChevronRight class="h-5 w-5 shrink-0 text-muted-foreground transition group-hover:translate-x-0.5 group-hover:text-foreground" />
            </Link>
        </div>
    </div>
</template>
