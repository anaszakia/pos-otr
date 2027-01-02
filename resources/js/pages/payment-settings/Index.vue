<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { CreditCard, Pencil, Plus, QrCode, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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

interface PaymentSetting {
    id: number;
    name: string;
    type: 'bank' | 'qris';
    account_number: string | null;
    account_holder: string | null;
    qris_image_url: string | null;
    is_active: boolean;
    sort_order: number;
}

defineProps<{
    paymentSettings: PaymentSetting[];
}>();

const isModalOpen = ref(false);
const editingItem = ref<PaymentSetting | null>(null);
const isDeleteOpen = ref(false);
const itemToDelete = ref<PaymentSetting | null>(null);

const form = useForm({
    name: '',
    type: 'bank' as 'bank' | 'qris',
    account_number: '',
    account_holder: '',
    qris_image: null as File | null,
    is_active: true,
    sort_order: 0,
});

const openCreate = () => {
    editingItem.value = null;
    form.reset();
    form.clearErrors();
    form.type = 'bank';
    form.is_active = true;
    form.sort_order = 0;
    isModalOpen.value = true;
};

const openEdit = (item: PaymentSetting) => {
    editingItem.value = item;
    form.clearErrors();
    form.name = item.name;
    form.type = item.type;
    form.account_number = item.account_number ?? '';
    form.account_holder = item.account_holder ?? '';
    form.qris_image = null;
    form.is_active = item.is_active;
    form.sort_order = item.sort_order;
    isModalOpen.value = true;
};

const handleFileChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    form.qris_image = target.files?.[0] ?? null;
};

const submit = () => {
    if (editingItem.value) {
        form.transform((data) => ({
            ...data,
            _method: 'put',
        })).post(`/payment-settings/${editingItem.value.id}`, {
            forceFormData: true,
            onSuccess: () => {
                isModalOpen.value = false;
                toast.success('Opsi pembayaran berhasil diperbarui!');
            },
            onError: () => toast.error('Gagal memperbarui opsi pembayaran.'),
        });
        return;
    }

    form.transform((data) => data).post('/payment-settings', {
        forceFormData: true,
        onSuccess: () => {
            isModalOpen.value = false;
            toast.success('Opsi pembayaran berhasil ditambahkan!');
        },
        onError: () => toast.error('Gagal menambahkan opsi pembayaran.'),
    });
};

const confirmDelete = (item: PaymentSetting) => {
    itemToDelete.value = item;
    isDeleteOpen.value = true;
};

const executeDelete = () => {
    if (!itemToDelete.value) {
        return;
    }

    router.delete(`/payment-settings/${itemToDelete.value.id}`, {
        onSuccess: () => {
            isDeleteOpen.value = false;
            itemToDelete.value = null;
            toast.success('Opsi pembayaran berhasil dihapus!');
        },
    });
};
</script>

<template>
    <div class="space-y-6 p-6">
        <Head title="Opsi Pembayaran" />

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Opsi Pembayaran</h1>
                <p class="text-sm text-muted-foreground">
                    Atur nomor rekening bank dan gambar QRIS yang tampil di halaman pemesanan pembeli.
                </p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                Tambah Opsi
            </Button>
        </div>

        <div
            v-if="paymentSettings.length === 0"
            class="rounded-lg border bg-card p-10 text-center text-muted-foreground"
        >
            <CreditCard class="mx-auto mb-2 h-8 w-8 opacity-50" />
            Belum ada opsi pembayaran. Tambahkan rekening bank atau QRIS agar pembeli bisa transfer.
        </div>

        <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div
                v-for="item in paymentSettings"
                :key="item.id"
                class="flex flex-col justify-between gap-4 rounded-xl border bg-card p-5"
            >
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <QrCode v-if="item.type === 'qris'" class="h-5 w-5 text-primary" />
                            <CreditCard v-else class="h-5 w-5 text-primary" />
                            <h2 class="font-semibold">{{ item.name }}</h2>
                        </div>
                        <Badge :variant="item.is_active ? 'default' : 'secondary'">
                            {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                        </Badge>
                    </div>

                    <div v-if="item.type === 'bank'" class="space-y-1 text-sm">
                        <p class="font-mono text-base font-bold tracking-wide">{{ item.account_number }}</p>
                        <p class="text-muted-foreground">a.n. {{ item.account_holder }}</p>
                    </div>

                    <div v-else-if="item.qris_image_url" class="overflow-hidden rounded-lg border bg-white p-2">
                        <img :src="item.qris_image_url" :alt="item.name" class="mx-auto max-h-48 object-contain" />
                    </div>
                </div>

                <div class="flex justify-end gap-1 border-t pt-3">
                    <Button variant="ghost" size="icon" @click="openEdit(item)">
                        <Pencil class="h-4 w-4" />
                    </Button>
                    <Button variant="ghost" size="icon" class="text-destructive hover:text-destructive" @click="confirmDelete(item)">
                        <Trash2 class="h-4 w-4" />
                    </Button>
                </div>
            </div>
        </div>

        <Dialog v-model:open="isModalOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{{ editingItem ? 'Edit Opsi Pembayaran' : 'Tambah Opsi Pembayaran' }}</DialogTitle>
                    <DialogDescription>Pilih tipe rekening bank atau QRIS.</DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submit">
                    <div class="space-y-2">
                        <Label for="type">Tipe Pembayaran</Label>
                        <select
                            id="type"
                            v-model="form.type"
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                        >
                            <option value="bank">Rekening Bank / E-Wallet</option>
                            <option value="qris">QRIS</option>
                        </select>
                        <InputError :message="form.errors.type" />
                    </div>

                    <div class="space-y-2">
                        <Label for="name">{{ form.type === 'bank' ? 'Nama Bank / E-Wallet' : 'Nama QRIS' }}</Label>
                        <Input id="name" v-model="form.name" :placeholder="form.type === 'bank' ? 'Contoh: BCA / SeaBank' : 'Contoh: QRIS OTR DIMAS ZAENAL'" required />
                        <InputError :message="form.errors.name" />
                    </div>

                    <template v-if="form.type === 'bank'">
                        <div class="space-y-2">
                            <Label for="account_number">Nomor Rekening</Label>
                            <Input id="account_number" v-model="form.account_number" placeholder="1234567890" required />
                            <InputError :message="form.errors.account_number" />
                        </div>

                        <div class="space-y-2">
                            <Label for="account_holder">Atas Nama</Label>
                            <Input id="account_holder" v-model="form.account_holder" placeholder="Nama pemilik rekening" required />
                            <InputError :message="form.errors.account_holder" />
                        </div>
                    </template>

                    <div v-else class="space-y-2">
                        <Label for="qris_image">Gambar QRIS</Label>
                        <Input id="qris_image" type="file" accept=".jpg,.jpeg,.png,.webp" @change="handleFileChange" />
                        <p class="text-xs text-muted-foreground">Format JPG, PNG, atau WEBP (maks 2 MB).</p>
                        <InputError :message="form.errors.qris_image" />
                    </div>

                    <div class="flex items-center space-x-2">
                        <Checkbox id="is_active" v-model="form.is_active" />
                        <Label for="is_active" class="cursor-pointer font-normal">Aktif & tampil di halaman pemesanan</Label>
                    </div>

                    <DialogFooter>
                        <DialogClose as-child>
                            <Button type="button" variant="outline">Batal</Button>
                        </DialogClose>
                        <Button type="submit" :disabled="form.processing">Simpan</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDeleteModal
            v-model:open="isDeleteOpen"
            title="Hapus Opsi Pembayaran"
            :description="`Apakah kamu yakin ingin menghapus '${itemToDelete?.name}'?`"
            @confirm="executeDelete"
        />
    </div>
</template>
