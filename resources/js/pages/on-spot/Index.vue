<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarDays, ChevronRight, Receipt } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';

interface SessionOption {
    id: number;
    name: string;
    status: 'draft' | 'open' | 'closed';
    scheduled_at: string;
    menus_count: number;
}

defineProps<{
    sessions: SessionOption[];
}>();

const statusLabel = (status: SessionOption['status']): string => {
    if (status === 'open') {
        return 'Dibuka';
    }
    if (status === 'closed') {
        return 'Ditutup';
    }
    return 'Draf';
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
        <Head title="Kasir On the Spot — Pilih Sesi" />

        <div>
            <h1 class="text-2xl font-bold tracking-tight">Kasir On the Spot</h1>
            <p class="text-sm text-muted-foreground">
                Pilih sesi terlebih dahulu untuk membuka menu kasir.
            </p>
        </div>

        <div
            v-if="sessions.length === 0"
            class="rounded-lg border bg-card p-10 text-center text-muted-foreground"
        >
            <Receipt class="mx-auto mb-3 h-10 w-10 opacity-40" />
            <p class="font-medium text-foreground">Belum ada sesi dengan menu tersedia</p>
            <p class="mt-1 text-sm">Tambahkan menu pada sesi jastip terlebih dahulu.</p>
        </div>

        <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Link
                v-for="session in sessions"
                :key="session.id"
                :href="`/on-spot/${session.id}`"
                class="group flex items-center justify-between gap-4 rounded-xl border bg-card p-5 shadow-xs transition hover:border-primary/50"
            >
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-semibold">{{ session.name }}</h2>
                        <Badge :variant="session.status === 'open' ? 'default' : 'secondary'">
                            {{ statusLabel(session.status) }}
                        </Badge>
                    </div>
                    <p class="inline-flex items-center gap-1.5 text-xs text-muted-foreground">
                        <CalendarDays class="h-3.5 w-3.5" />
                        {{ formatDateTime(session.scheduled_at) }}
                    </p>
                    <p class="text-xs text-muted-foreground">{{ session.menus_count }} menu tersedia</p>
                </div>
                <ChevronRight class="h-5 w-5 shrink-0 text-muted-foreground transition group-hover:translate-x-0.5 group-hover:text-foreground" />
            </Link>
        </div>
    </div>
</template>
