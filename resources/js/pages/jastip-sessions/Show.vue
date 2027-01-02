<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Lock, LockOpen, Pencil, Plus, Trash2, UtensilsCrossed } from '@lucide/vue';
import { computed, ref } from 'vue';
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

type SessionStatus = 'draft' | 'open' | 'closed';

interface SessionMenu {
    id: number;
    jastip_session_id: number;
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
    order_start_at: string | null;
    order_deadline_at: string;
    description: string | null;
    pickup_location: string | null;
    status: SessionStatus;
    display_status: 'open' | 'coming_soon' | 'closed';
    menus: SessionMenu[];
}

const props = defineProps<{
    session: JastipSession;
}>();

const isClosed = computed(() => props.session.status === 'closed');
const isEditSessionOpen = ref(false);
const isMenuModalOpen = ref(false);
const editingMenu = ref<SessionMenu | null>(null);
const isDeleteMenuOpen = ref(false);
const menuToDelete = ref<SessionMenu | null>(null);

const toDateTimeLocal = (value: string): string => {
    const date = new Date(value);
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
};

const sessionForm = useForm({
    name: props.session.name,
    scheduled_at: toDateTimeLocal(props.session.scheduled_at),
    order_start_at: props.session.order_start_at ? toDateTimeLocal(props.session.order_start_at) : '',
    order_deadline_at: toDateTimeLocal(props.session.order_deadline_at),
    pickup_location: props.session.pickup_location ?? '',
    description: props.session.description ?? '',
});

const menuForm = useForm({
    name: '',
    image: null as File | null,
    price: 0,
    is_stock_limited: false,
    stock_quantity: null as number | null,
    is_available: true,
});

const handleImageChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    menuForm.image = target.files?.[0] ?? null;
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

const statusLabel = computed(() => {
    if (props.session.display_status === 'open') {
        return 'Dibuka';
    }
    if (props.session.display_status === 'coming_soon') {
        return props.session.status === 'draft' ? 'Draf' : 'Coming Soon';
    }
    return 'Ditutup';
});

const statusVariant = computed<'default' | 'secondary' | 'destructive'>(() => {
    if (props.session.display_status === 'open') {
        return 'default';
    }
    if (props.session.display_status === 'closed') {
        return 'destructive';
    }
    return 'secondary';
});

const openEditSession = () => {
    sessionForm.name = props.session.name;
    sessionForm.scheduled_at = toDateTimeLocal(props.session.scheduled_at);
    sessionForm.order_start_at = props.session.order_start_at ? toDateTimeLocal(props.session.order_start_at) : '';
    sessionForm.order_deadline_at = toDateTimeLocal(props.session.order_deadline_at);
    sessionForm.pickup_location = props.session.pickup_location ?? '';
    sessionForm.description = props.session.description ?? '';
    sessionForm.clearErrors();
    isEditSessionOpen.value = true;
};

const submitSession = () => {
    sessionForm.put(`/jastip-sessions/${props.session.id}`, {
        onSuccess: () => {
            isEditSessionOpen.value = false;
            toast.success('Sesi jastip berhasil diperbarui!');
        },
        onError: () => {
            toast.error('Gagal memperbarui sesi.');
        },
    });
};

const openSession = () => {
    router.post(
        `/jastip-sessions/${props.session.id}/open`,
        {},
        {
            onSuccess: () => toast.success('Sesi jastip berhasil dibuka!'),
            onError: (errors) => toast.error(errors.status ?? 'Gagal membuka sesi.'),
        },
    );
};

const closeSession = () => {
    router.post(
        `/jastip-sessions/${props.session.id}/close`,
        {},
        {
            onSuccess: () => toast.success('Sesi jastip berhasil ditutup!'),
            onError: () => toast.error('Gagal menutup sesi.'),
        },
    );
};

const openCreateMenu = () => {
    editingMenu.value = null;
    menuForm.reset();
    menuForm.clearErrors();
    menuForm.image = null;
    menuForm.is_stock_limited = false;
    menuForm.stock_quantity = null;
    menuForm.is_available = true;
    isMenuModalOpen.value = true;
};

const openEditMenu = (menu: SessionMenu) => {
    editingMenu.value = menu;
    menuForm.clearErrors();
    menuForm.name = menu.name;
    menuForm.image = null;
    menuForm.price = menu.price;
    menuForm.is_stock_limited = menu.is_stock_limited;
    menuForm.stock_quantity = menu.stock_quantity;
    menuForm.is_available = menu.is_available;
    isMenuModalOpen.value = true;
};

const submitMenu = () => {
    if (editingMenu.value) {
        menuForm
            .transform((data) => ({
                ...data,
                _method: 'put',
            }))
            .post(`/jastip-sessions/${props.session.id}/menus/${editingMenu.value.id}`, {
                forceFormData: true,
                onSuccess: () => {
                    isMenuModalOpen.value = false;
                    toast.success('Menu berhasil diperbarui!');
                },
                onError: () => toast.error('Gagal memperbarui menu.'),
            });
        return;
    }

    menuForm
        .transform((data) => data)
        .post(`/jastip-sessions/${props.session.id}/menus`, {
            forceFormData: true,
            onSuccess: () => {
                isMenuModalOpen.value = false;
                toast.success('Menu berhasil ditambahkan!');
            },
            onError: () => toast.error('Gagal menambahkan menu.'),
        });
};

const confirmDeleteMenu = (menu: SessionMenu) => {
    menuToDelete.value = menu;
    isDeleteMenuOpen.value = true;
};

const executeDeleteMenu = () => {
    if (!menuToDelete.value) {
        return;
    }

    router.delete(`/jastip-sessions/${props.session.id}/menus/${menuToDelete.value.id}`, {
        onSuccess: () => {
            isDeleteMenuOpen.value = false;
            menuToDelete.value = null;
            toast.success('Menu berhasil dihapus!');
        },
        onError: () => toast.error('Gagal menghapus menu.'),
    });
};
</script>

<template>
    <div class="space-y-6 p-6">
        <Head :title="session.name" />

        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1">
                <Link
                    href="/jastip-sessions"
                    class="inline-flex items-center text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft class="mr-1 h-4 w-4" />
                    Kembali ke daftar sesi
                </Link>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-bold tracking-tight">{{ session.name }}</h1>
                    <Badge :variant="statusVariant">{{ statusLabel }}</Badge>
                </div>
                <p class="text-sm text-muted-foreground">
                    Periode order:
                    <span v-if="session.order_start_at">{{ formatDateTime(session.order_start_at) }} – </span>
                    {{ formatDateTime(session.order_deadline_at) }} · Jadwal sesi:
                    {{ formatDateTime(session.scheduled_at) }}
                </p>
                <p v-if="session.description" class="text-sm text-muted-foreground">
                    {{ session.description }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <Button variant="outline" @click="openEditSession">
                    <Pencil class="mr-2 h-4 w-4" />
                    Edit Sesi
                </Button>
                <Button
                    v-if="session.status !== 'open'"
                    :disabled="session.display_status === 'closed'"
                    :title="
                        session.display_status === 'closed'
                            ? 'Perpanjang batas akhir pemesanan untuk membuka kembali'
                            : 'Buka sesi agar dapat menerima pesanan'
                    "
                    @click="openSession"
                >
                    <LockOpen class="mr-2 h-4 w-4" />
                    Buka Sesi
                </Button>
                <Button v-if="session.status === 'open'" variant="destructive" @click="closeSession">
                    <Lock class="mr-2 h-4 w-4" />
                    Tutup Sesi
                </Button>
            </div>
        </div>

        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold">Menu Sesi</h2>
                    <p class="text-sm text-muted-foreground">
                        Atur harga, ketersediaan, dan batas stok opsional untuk sesi ini.
                    </p>
                </div>
                <Button :disabled="isClosed" @click="openCreateMenu">
                    <Plus class="mr-2 h-4 w-4" />
                    Tambah Menu
                </Button>
            </div>

            <div class="overflow-hidden rounded-lg border bg-card">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b bg-muted/50 text-left">
                            <tr>
                                <th class="px-4 py-3 font-medium">Nama Menu</th>
                                <th class="px-4 py-3 font-medium">Harga</th>
                                <th class="px-4 py-3 font-medium">Stok</th>
                                <th class="px-4 py-3 font-medium">Ketersediaan</th>
                                <th class="px-4 py-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-if="session.menus.length === 0">
                                <td colspan="5" class="px-4 py-10 text-center text-muted-foreground">
                                    <UtensilsCrossed class="mx-auto mb-2 h-8 w-8 opacity-50" />
                                    Belum ada menu di sesi ini.
                                </td>
                            </tr>
                            <tr v-for="menu in session.menus" :key="menu.id" class="hover:bg-muted/30">
                                <td class="px-4 py-3 font-medium">
                                    <div class="flex items-center gap-3">
                                        <img
                                            v-if="menu.image_url"
                                            :src="menu.image_url"
                                            :alt="menu.name"
                                            class="h-10 w-10 rounded-md object-cover border"
                                        />
                                        <div
                                            v-else
                                            class="flex h-10 w-10 items-center justify-center rounded-md border bg-muted text-muted-foreground"
                                        >
                                            <UtensilsCrossed class="h-4 w-4 opacity-50" />
                                        </div>
                                        <span>{{ menu.name }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">{{ formatCurrency(menu.price) }}</td>
                                <td class="px-4 py-3">
                                    <span v-if="menu.is_stock_limited">{{ menu.stock_quantity }}</span>
                                    <span v-else class="text-muted-foreground">Tidak terbatas</span>
                                </td>
                                <td class="px-4 py-3">
                                    <Badge :variant="menu.is_available ? 'default' : 'secondary'">
                                        {{ menu.is_available ? 'Tersedia' : 'Habis' }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            title="Edit Menu"
                                            :disabled="isClosed"
                                            @click="openEditMenu(menu)"
                                        >
                                            <Pencil class="h-4 w-4" />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            class="text-destructive hover:text-destructive"
                                            title="Hapus Menu"
                                            :disabled="isClosed"
                                            @click="confirmDeleteMenu(menu)"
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
        </div>

        <Dialog v-model:open="isEditSessionOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Edit Sesi Jastip</DialogTitle>
                    <DialogDescription>Perbarui informasi jadwal dan keterangan sesi.</DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitSession">
                    <div class="space-y-2">
                        <Label for="edit_name">Nama Sesi</Label>
                        <Input id="edit_name" v-model="sessionForm.name" required />
                        <InputError :message="sessionForm.errors.name" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2">
                            <Label for="edit_order_start_at">Mulai Pemesanan</Label>
                            <Input id="edit_order_start_at" v-model="sessionForm.order_start_at" type="datetime-local" />
                            <InputError :message="sessionForm.errors.order_start_at" />
                        </div>

                        <div class="space-y-2">
                            <Label for="edit_order_deadline_at">Batas Akhir Pemesanan</Label>
                            <Input id="edit_order_deadline_at" v-model="sessionForm.order_deadline_at" type="datetime-local" required />
                            <InputError :message="sessionForm.errors.order_deadline_at" />
                        </div>
                    </div>

                    <div class="space-y-2">
                        <Label for="edit_scheduled_at">Jadwal Sesi</Label>
                        <Input id="edit_scheduled_at" v-model="sessionForm.scheduled_at" type="datetime-local" required />
                        <InputError :message="sessionForm.errors.scheduled_at" />
                    </div>

                    <div class="space-y-2">
                        <Label for="edit_pickup_location">Tempat Pengambilan / Alamat Lengkap</Label>
                        <Input
                            id="edit_pickup_location"
                            v-model="sessionForm.pickup_location"
                            placeholder="Contoh: Alun-alun Pati, Jl. P. Sudirman No. 1"
                        />
                        <InputError :message="sessionForm.errors.pickup_location" />
                    </div>

                    <div class="space-y-2">
                        <Label for="edit_description">Keterangan</Label>
                        <textarea
                            id="edit_description"
                            v-model="sessionForm.description"
                            rows="3"
                            class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                        />
                        <InputError :message="sessionForm.errors.description" />
                    </div>

                    <DialogFooter>
                        <DialogClose as-child>
                            <Button type="button" variant="outline">Batal</Button>
                        </DialogClose>
                        <Button type="submit" :disabled="sessionForm.processing">Simpan</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="isMenuModalOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{{ editingMenu ? 'Edit Menu' : 'Tambah Menu' }}</DialogTitle>
                    <DialogDescription>Atur nama, harga, dan stok untuk menu di sesi ini.</DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitMenu">
                    <div class="space-y-2">
                        <Label for="menu_name">Nama Menu</Label>
                        <Input id="menu_name" v-model="menuForm.name" placeholder="Contoh: Nasi Box Ayam Bakar" required />
                        <InputError :message="menuForm.errors.name" />
                    </div>

                    <div class="space-y-2">
                        <Label for="menu_image">Foto Produk (Opsional)</Label>
                        <Input id="menu_image" type="file" accept=".jpg,.jpeg,.png,.webp" @change="handleImageChange" />
                        <p class="text-xs text-muted-foreground">Format JPG, PNG, atau WEBP (maks 2 MB).</p>
                        <InputError :message="menuForm.errors.image" />
                    </div>

                    <div class="space-y-2">
                        <Label for="menu_price">Harga (Rp)</Label>
                        <Input id="menu_price" v-model.number="menuForm.price" type="number" min="0" required />
                        <InputError :message="menuForm.errors.price" />
                    </div>

                    <div class="flex items-center space-x-2">
                        <Checkbox id="is_stock_limited" v-model="menuForm.is_stock_limited" />
                        <Label for="is_stock_limited" class="cursor-pointer font-normal">Batasi jumlah stok</Label>
                    </div>

                    <div v-if="menuForm.is_stock_limited" class="space-y-2">
                        <Label for="stock_quantity">Jumlah Stok Ready</Label>
                        <Input id="stock_quantity" v-model.number="menuForm.stock_quantity" type="number" min="0" required />
                        <InputError :message="menuForm.errors.stock_quantity" />
                    </div>

                    <div class="flex items-center space-x-2">
                        <Checkbox id="is_available" v-model="menuForm.is_available" />
                        <Label for="is_available" class="cursor-pointer font-normal">Menu tersedia</Label>
                    </div>

                    <DialogFooter>
                        <DialogClose as-child>
                            <Button type="button" variant="outline">Batal</Button>
                        </DialogClose>
                        <Button type="submit" :disabled="menuForm.processing">Simpan</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDeleteModal
            v-model:open="isDeleteMenuOpen"
            title="Hapus Menu"
            :description="`Apakah kamu yakin ingin menghapus menu '${menuToDelete?.name}'?`"
            @confirm="executeDeleteMenu"
        />
    </div>
</template>
