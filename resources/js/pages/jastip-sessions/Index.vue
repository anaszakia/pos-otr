<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { CalendarDays, Eye, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue';
import InputError from '@/components/InputError.vue';
import PaginationControls from '@/components/PaginationControls.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { PaginatedCollection } from '@/types/pagination';

type SessionStatus = 'draft' | 'open' | 'closed';

interface JastipSession {
    id: number;
    name: string;
    scheduled_at: string;
    order_start_at: string | null;
    order_deadline_at: string;
    description: string | null;
    pickup_location: string | null;
    status: SessionStatus;
    display_status: 'open' | 'coming_soon' | 'closed';
    menus_count: number;
    orders_count: number;
}

defineProps<{
    sessions: PaginatedCollection<JastipSession>;
}>();

const isModalOpen = ref(false);
const isDeleteModalOpen = ref(false);
const sessionToDelete = ref<JastipSession | null>(null);

const form = useForm({
    name: '',
    scheduled_at: '',
    order_start_at: '',
    order_deadline_at: '',
    pickup_location: '',
    description: '',
});

const statusLabel = (session: JastipSession): string => {
    if (session.display_status === 'open') {
        return 'Dibuka';
    }
    if (session.display_status === 'coming_soon') {
        return session.status === 'draft' ? 'Draf' : 'Coming Soon';
    }
    return 'Ditutup';
};

const statusVariant = (session: JastipSession): 'default' | 'secondary' | 'destructive' => {
    if (session.display_status === 'open') {
        return 'default';
    }
    if (session.display_status === 'closed') {
        return 'destructive';
    }
    return 'secondary';
};

const formatDateTime = (value: string): string => {
    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    }).format(new Date(value));
};

const openCreateModal = () => {
    form.reset();
    form.clearErrors();
    isModalOpen.value = true;
};

const submit = () => {
    form.post('/jastip-sessions', {
        onSuccess: () => {
            isModalOpen.value = false;
            toast.success('Sesi jastip berhasil dibuat!');
        },
        onError: () => {
            toast.error('Gagal membuat sesi jastip. Periksa kembali isian.');
        },
    });
};

const confirmDelete = (session: JastipSession) => {
    sessionToDelete.value = session;
    isDeleteModalOpen.value = true;
};

const executeDelete = () => {
    if (!sessionToDelete.value) {
        return;
    }

    useForm({}).delete(`/jastip-sessions/${sessionToDelete.value.id}`, {
        onSuccess: () => {
            isDeleteModalOpen.value = false;
            sessionToDelete.value = null;
            toast.success('Sesi jastip berhasil dihapus!');
        },
        onError: (errors) => {
            isDeleteModalOpen.value = false;
            toast.error(errors.session ?? 'Sesi tidak dapat dihapus.');
        },
    });
};
</script>

<template>
    <div class="space-y-6 p-6">
        <Head title="Sesi Jastip" />

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Sesi Jastip</h1>
                <p class="text-sm text-muted-foreground">
                    Kelola jadwal, batas pemesanan, status buka/tutup, dan menu per sesi.
                </p>
            </div>
            <Button @click="openCreateModal">
                <Plus class="mr-2 h-4 w-4" />
                Buat Sesi
            </Button>
        </div>

        <div class="overflow-hidden rounded-lg border bg-card">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">Nama Sesi</th>
                            <th class="px-4 py-3 font-medium">Alamat Pengambilan</th>
                            <th class="px-4 py-3 font-medium">Jadwal Sesi</th>
                            <th class="px-4 py-3 font-medium">Batas Order</th>
                            <th class="px-4 py-3 font-medium">Menu</th>
                            <th class="px-4 py-3 font-medium">Pesanan</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-if="sessions.data.length === 0">
                            <td colspan="8" class="px-4 py-10 text-center text-muted-foreground">
                                <CalendarDays class="mx-auto mb-2 h-8 w-8 opacity-50" />
                                Belum ada sesi jastip. Klik <strong>Buat Sesi</strong> untuk memulai.
                            </td>
                        </tr>
                        <tr v-for="session in sessions.data" :key="session.id" class="hover:bg-muted/30">
                            <td class="px-4 py-3 font-medium">
                                <Link :href="`/jastip-sessions/${session.id}`" class="hover:underline">
                                    {{ session.name }}
                                </Link>
                            </td>
                            <td class="max-w-[200px] truncate px-4 py-3 text-muted-foreground" :title="session.pickup_location ?? ''">
                                {{ session.pickup_location || '-' }}
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ formatDateTime(session.scheduled_at) }}
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ formatDateTime(session.order_deadline_at) }}
                            </td>
                            <td class="px-4 py-3">{{ session.menus_count }}</td>
                            <td class="px-4 py-3">{{ session.orders_count }}</td>
                            <td class="px-4 py-3">
                                <Badge :variant="statusVariant(session)">
                                    {{ statusLabel(session) }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <Button variant="ghost" size="icon" as-child title="Detail & Menu">
                                        <Link :href="`/jastip-sessions/${session.id}`">
                                            <Eye class="h-4 w-4" />
                                        </Link>
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        class="text-destructive hover:text-destructive"
                                        title="Hapus Sesi"
                                        :disabled="session.orders_count > 0"
                                        @click="confirmDelete(session)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <PaginationControls v-if="sessions.last_page > 1" :meta="sessions" />

        <Dialog v-model:open="isModalOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Buat Sesi Jastip</DialogTitle>
                    <DialogDescription>
                        Sesi baru akan disimpan sebagai <strong>Draf</strong> agar kamu bisa menambahkan menu terlebih dahulu.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submit">
                    <div class="space-y-2">
                        <Label for="name">Nama Sesi</Label>
                        <Input id="name" v-model="form.name" placeholder="Contoh: PO Sabtu Minggu" required />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2">
                            <Label for="order_start_at">Mulai Pemesanan</Label>
                            <Input id="order_start_at" v-model="form.order_start_at" type="datetime-local" />
                            <InputError :message="form.errors.order_start_at" />
                        </div>

                        <div class="space-y-2">
                            <Label for="order_deadline_at">Batas Akhir Pemesanan</Label>
                            <Input id="order_deadline_at" v-model="form.order_deadline_at" type="datetime-local" required />
                            <InputError :message="form.errors.order_deadline_at" />
                        </div>
                    </div>

                    <div class="space-y-2">
                        <Label for="scheduled_at">Jadwal Sesi / Pengambilan</Label>
                        <Input id="scheduled_at" v-model="form.scheduled_at" type="datetime-local" required />
                        <InputError :message="form.errors.scheduled_at" />
                    </div>

                    <div class="space-y-2">
                        <Label for="pickup_location">Tempat Pengambilan (Opsional)</Label>
                        <Input id="pickup_location" v-model="form.pickup_location" placeholder="Contoh: Alun-alun Pati / Depan Pasar" />
                        <InputError :message="form.errors.pickup_location" />
                    </div>

                    <div class="space-y-2">
                        <Label for="description">Keterangan (Opsional)</Label>
                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="3"
                            class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                            placeholder="Catatan lokasi pengambilan atau info tambahan..."
                        />
                        <InputError :message="form.errors.description" />
                    </div>

                    <DialogFooter>
                        <DialogClose as-child>
                            <Button type="button" variant="outline">Batal</Button>
                        </DialogClose>
                        <Button type="submit" :disabled="form.processing">Simpan Draf</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDeleteModal
            v-model:open="isDeleteModalOpen"
            title="Hapus Sesi Jastip"
            :description="`Apakah kamu yakin ingin menghapus sesi '${sessionToDelete?.name}'?`"
            @confirm="executeDelete"
        />
    </div>
</template>
