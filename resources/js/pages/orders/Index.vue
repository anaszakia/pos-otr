<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Download, Eye, FileText, Minus, Plus, Printer, ScanLine, Search, ShoppingBag, UtensilsCrossed } from '@lucide/vue';
import { Html5Qrcode } from 'html5-qrcode';
import { computed, nextTick, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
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

interface NextStatus {
    value: string;
    label: string;
}

interface PaymentSummary {
    id: number;
    method: string;
    status: string;
    amount: number;
    proof_path: string | null;
}

interface Order {
    id: number;
    order_number: string;
    source: 'jastip' | 'on_spot';
    customer_name: string;
    total_amount: number;
    status: string;
    ordered_at: string;
    session?: { id: number; name: string } | null;
    payments?: PaymentSummary[];
    allowed_next_statuses: NextStatus[];
}

interface SessionOption {
    id: number;
    name: string;
}

interface MenuOption {
    id: number;
    name: string;
    image_url: string | null;
    price: number;
    is_stock_limited: boolean;
    stock_quantity: number | null;
}

interface MenuStat {
    id: number;
    name: string;
    total_quantity: number;
}

const props = defineProps<{
    orders: PaginatedCollection<Order>;
    sessions: SessionOption[];
    selectedSession?: { id: number; name: string; status: string } | null;
    sessionMenus: MenuOption[];
    menuStats: MenuStat[];
    totalReceivedAmount: number;
    filters: {
        source?: string;
        status?: string;
        session_id?: string;
        search?: string;
    };
}>();

const filterForm = reactive({
    search: props.filters.search ?? '',
    source: props.filters.source ?? '',
    status: props.filters.status ?? '',
    session_id: props.filters.session_id ?? '',
});

const scanOpen = ref(false);
const scanError = ref('');
let html5QrCode: Html5Qrcode | null = null;

const stopQrScanner = async () => {
    if (html5QrCode) {
        try {
            if (html5QrCode.isScanning) {
                await html5QrCode.stop();
            }
            html5QrCode.clear();
        } catch {
            // ignore cleanup errors
        }
        html5QrCode = null;
    }
};

const startQrScanner = async () => {
    scanError.value = '';
    await nextTick();
    try {
        if (!navigator.mediaDevices?.getUserMedia) {
            scanError.value = 'Browser ini tidak mendukung akses kamera.';
            return;
        }

        // Explicitly request permission so the browser shows the native "Allow Camera" prompt
        const tempStream = await navigator.mediaDevices.getUserMedia({ video: true });
        tempStream.getTracks().forEach((track) => track.stop());

        html5QrCode = new Html5Qrcode('qr-reader');
        const config = { fps: 10, qrbox: { width: 230, height: 230 } };
        const onSuccess = async (decodedText: string) => {
            const code = decodedText.trim();
            await stopQrScanner();
            scanOpen.value = false;
            filterForm.search = code;
            toast.success(`QR terbaca: ${code}`);
            applyFilters();
        };
        const onFailure = () => {
            // ignore frame decode misses
        };

        try {
            await html5QrCode.start({ facingMode: 'environment' }, config, onSuccess, onFailure);
        } catch {
            const cameras = await Html5Qrcode.getCameras();
            if (cameras.length > 0) {
                await html5QrCode.start(cameras[0].id, config, onSuccess, onFailure);
            } else {
                await html5QrCode.start({ facingMode: 'user' }, config, onSuccess, onFailure);
            }
        }
    } catch (error) {
        const message = error instanceof Error ? error.message : '';
        scanError.value = `Tidak dapat mengakses kamera. Pastikan izin kamera diizinkan di browser.${message ? ` (${message})` : ''}`;
    }
};

const openQrScanner = () => {
    scanOpen.value = true;
};

watch(scanOpen, (open) => {
    if (open) {
        startQrScanner();
    } else {
        stopQrScanner();
    }
});

onBeforeUnmount(() => {
    stopQrScanner();
});

const statusLabels: Record<string, string> = {
    pending_payment: 'Menunggu Pembayaran',
    pending_verification: 'Menunggu Verifikasi',
    paid: 'Dibayar',
    processing: 'Diproses',
    ready_for_pickup: 'Siap Diserahkan',
    completed: 'Selesai',
    payment_rejected: 'Pembayaran Ditolak',
    cancelled: 'Dibatalkan',
};

const statusVariant = (status: string): 'default' | 'secondary' | 'destructive' => {
    if (status === 'payment_rejected' || status === 'cancelled') {
        return 'destructive';
    }
    if (status === 'paid' || status === 'completed' || status === 'ready_for_pickup') {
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

const isManualModalOpen = ref(false);
const manualQuantities = reactive<Record<number, number>>({});

const manualForm = useForm({
    jastip_session_id: props.selectedSession?.id ?? 0,
    customer_name: '',
    customer_whatsapp: '',
    customer_address: '',
    payment_method: 'transfer' as 'cash' | 'transfer' | 'qris',
    order_status: 'paid' as 'paid' | 'pending_verification',
    notes: '',
    proof: null as File | null,
    items: [] as Array<{ session_menu_id: number; quantity: number }>,
});

const openManualModal = () => {
    manualForm.reset();
    manualForm.clearErrors();
    manualForm.jastip_session_id = props.selectedSession?.id ?? 0;
    manualForm.payment_method = 'transfer';
    manualForm.order_status = 'paid';
    manualForm.proof = null;
    for (const menu of props.sessionMenus) {
        manualQuantities[menu.id] = 0;
    }
    isManualModalOpen.value = true;
};

const manualTotal = computed(() => {
    return props.sessionMenus.reduce((sum, menu) => sum + menu.price * (manualQuantities[menu.id] ?? 0), 0);
});

const handleManualProofChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    manualForm.proof = target.files?.[0] ?? null;
};

const submitManualOrder = () => {
    manualForm.items = props.sessionMenus
        .filter((menu) => (manualQuantities[menu.id] ?? 0) > 0)
        .map((menu) => ({
            session_menu_id: menu.id,
            quantity: manualQuantities[menu.id] ?? 0,
        }));

    if (manualForm.items.length === 0) {
        toast.error('Pilih minimal satu menu.');
        return;
    }

    manualForm.post('/orders/manual', {
        forceFormData: true,
        onSuccess: () => {
            isManualModalOpen.value = false;
            toast.success('Pesanan manual berhasil ditambahkan!');
        },
        onError: () => {
            toast.error('Gagal menyimpan pesanan manual.');
        },
    });
};

const previewOpen = ref(false);
const previewOrder = ref<Order | null>(null);
const previewProofUrl = ref<string | null>(null);

const firstProofPayment = (order: Order): PaymentSummary | null => {
    return order.payments?.find((p) => Boolean(p.proof_path)) ?? null;
};

const isPdfProof = (path: string | null): boolean => {
    return Boolean(path && path.toLowerCase().endsWith('.pdf'));
};

const openProofPreview = (order: Order, payment: PaymentSummary) => {
    previewOrder.value = order;
    previewProofUrl.value = `/orders/payments/${payment.id}/proof`;
    previewOpen.value = true;
};

const applyFilters = () => {
    router.get(
        '/orders',
        {
            search: filterForm.search || undefined,
            source: filterForm.source || undefined,
            status: filterForm.status || undefined,
            session_id: filterForm.session_id || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const updateOrderStatus = (order: Order, event: Event) => {
    const target = event.target as HTMLSelectElement;
    const nextStatus = target.value;
    if (!nextStatus || nextStatus === order.status) {
        return;
    }

    router.post(
        `/orders/${order.id}/status`,
        { status: nextStatus },
        {
            preserveScroll: true,
            onSuccess: () => toast.success(`Status ${order.order_number} diperbarui!`),
            onError: (errors) => {
                target.value = order.status;
                toast.error(errors.status ?? 'Gagal memperbarui status.');
            },
        },
    );
};
</script>

<template>
    <div class="space-y-6 p-6">
        <Head title="Daftar Pesanan" />

        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="space-y-1">
                <Link
                    href="/orders"
                    class="inline-flex items-center text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft class="mr-1 h-4 w-4" />
                    Ganti sesi
                </Link>
                <h1 class="text-2xl font-bold tracking-tight">
                    Pesanan & Verifikasi<span v-if="selectedSession"> — {{ selectedSession.name }}</span>
                </h1>
                <p class="text-sm text-muted-foreground">
                    Pantau pesanan jastip dan transaksi on the spot, verifikasi bukti transfer, dan proses status pesanan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <Button variant="outline" @click="openQrScanner">
                    <ScanLine class="mr-2 h-4 w-4" />
                    Scan QR
                </Button>
                <Button v-if="selectedSession" @click="openManualModal">
                    <Plus class="mr-2 h-4 w-4" />
                    Pesanan Manual
                </Button>
                <Button v-if="selectedSession" variant="outline" as-child>
                    <a :href="`/orders/export?session_id=${selectedSession.id}`">
                        <Download class="mr-2 h-4 w-4" />
                        Export Excel
                    </a>
                </Button>
            </div>
        </div>

        <!-- Dynamic Menu Statistics (verified payments only) -->
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-4 shadow-xs">
                <p class="truncate text-xs font-medium text-emerald-600 dark:text-emerald-400">Total Uang Diterima</p>
                <p class="mt-1 text-2xl font-bold tracking-tight text-emerald-700 dark:text-emerald-300">
                    {{ formatCurrency(totalReceivedAmount) }}
                </p>
            </div>
            <div
                v-for="stat in menuStats"
                :key="stat.id"
                class="rounded-xl border bg-card p-4 shadow-xs"
            >
                <p class="truncate text-xs font-medium text-muted-foreground">{{ stat.name }}</p>
                <p class="mt-1 text-2xl font-bold tracking-tight">
                    {{ stat.total_quantity }}
                    <span class="text-xs font-normal text-muted-foreground">porsi</span>
                </p>
            </div>
        </div>

        <form class="grid gap-3 rounded-lg border bg-card p-4 sm:grid-cols-3" @submit.prevent="applyFilters">
            <div class="relative">
                <Search class="absolute top-2.5 left-2.5 h-4 w-4 text-muted-foreground" />
                <Input v-model="filterForm.search" class="pl-8" placeholder="No. pesanan / nama..." />
            </div>

            <select
                v-model="filterForm.source"
                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                @change="applyFilters"
            >
                <option value="">Semua Sumber</option>
                <option value="jastip">Jastip</option>
                <option value="on_spot">On the Spot</option>
            </select>

            <div class="flex gap-2">
                <select
                    v-model="filterForm.status"
                    class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                    @change="applyFilters"
                >
                    <option value="">Semua Status</option>
                    <option v-for="(label, value) in statusLabels" :key="value" :value="value">
                        {{ label }}
                    </option>
                </select>
                <Button type="submit" variant="secondary">Cari</Button>
            </div>
        </form>

        <div class="overflow-hidden rounded-lg border bg-card">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">No. Pesanan</th>
                            <th class="px-4 py-3 font-medium">Pembeli</th>
                            <th class="px-4 py-3 font-medium">Sumber / Sesi</th>
                            <th class="px-4 py-3 font-medium">Total</th>
                            <th class="px-4 py-3 font-medium">Bukti Bayar</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 font-medium">Waktu</th>
                            <th class="px-4 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-if="orders.data.length === 0">
                            <td colspan="8" class="px-4 py-10 text-center text-muted-foreground">
                                <ShoppingBag class="mx-auto mb-2 h-8 w-8 opacity-50" />
                                Belum ada pesanan yang cocok.
                            </td>
                        </tr>
                        <tr v-for="order in orders.data" :key="order.id" class="hover:bg-muted/30">
                            <td class="px-4 py-3 font-mono font-medium">
                                <Link :href="`/orders/${order.id}`" class="hover:underline">
                                    {{ order.order_number }}
                                </Link>
                            </td>
                            <td class="px-4 py-3">{{ order.customer_name }}</td>
                            <td class="px-4 py-3">
                                <Badge variant="outline" class="mr-1.5">
                                    {{ order.source === 'jastip' ? 'Jastip' : 'On the Spot' }}
                                </Badge>
                                <span v-if="order.session" class="text-xs text-muted-foreground">
                                    {{ order.session.name }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-medium">{{ formatCurrency(order.total_amount) }}</td>
                            <td class="px-4 py-3">
                                <button
                                    v-if="firstProofPayment(order)"
                                    type="button"
                                    class="group relative inline-flex h-10 w-10 items-center justify-center overflow-hidden rounded-md border bg-muted transition hover:ring-2 hover:ring-primary/40"
                                    title="Klik untuk preview bukti bayar"
                                    @click="openProofPreview(order, firstProofPayment(order)!)"
                                >
                                    <FileText
                                        v-if="isPdfProof(firstProofPayment(order)!.proof_path)"
                                        class="h-5 w-5 text-muted-foreground"
                                    />
                                    <img
                                        v-else
                                        :src="`/orders/payments/${firstProofPayment(order)!.id}/proof`"
                                        :alt="`Bukti ${order.order_number}`"
                                        class="h-full w-full object-cover transition group-hover:scale-105"
                                    />
                                </button>
                                <span v-else class="text-xs text-muted-foreground">-</span>
                            </td>
                            <td class="px-4 py-3">
                                <select
                                    v-if="order.allowed_next_statuses.length > 0"
                                    :value="order.status"
                                    class="h-8 rounded-md border border-input bg-transparent px-2 text-xs font-medium shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                                    @change="updateOrderStatus(order, $event)"
                                >
                                    <option :value="order.status">
                                        {{ statusLabels[order.status] ?? order.status }}
                                    </option>
                                    <option
                                        v-for="next in order.allowed_next_statuses"
                                        :key="next.value"
                                        :value="next.value"
                                    >
                                        → {{ next.label }}
                                    </option>
                                </select>
                                <Badge v-else :variant="statusVariant(order.status)">
                                    {{ statusLabels[order.status] ?? order.status }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ formatDateTime(order.ordered_at) }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <Button
                                        v-if="order.status !== 'cancelled' && order.status !== 'payment_rejected'"
                                        variant="ghost"
                                        size="icon"
                                        as-child
                                        title="Cetak Struk Thermal"
                                    >
                                        <a :href="`/orders/${order.id}/thermal`" target="_blank" rel="noopener">
                                            <Printer class="h-4 w-4" />
                                        </a>
                                    </Button>
                                    <Button variant="ghost" size="icon" as-child title="Detail Pesanan">
                                        <Link :href="`/orders/${order.id}`">
                                            <Eye class="h-4 w-4" />
                                        </Link>
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <PaginationControls v-if="orders.last_page > 1" :meta="orders" />

        <!-- Manual Order Modal (for WhatsApp orders) -->
        <Dialog v-model:open="isManualModalOpen">
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Tambah Pesanan Manual</DialogTitle>
                    <DialogDescription v-if="selectedSession">
                        Input pesanan dari WhatsApp ke sesi <strong>{{ selectedSession.name }}</strong>.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitManualOrder">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <Label for="manual_name">Nama Pembeli</Label>
                            <Input id="manual_name" v-model="manualForm.customer_name" placeholder="Nama pembeli" required />
                            <InputError :message="manualForm.errors.customer_name" />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="manual_wa">No. WhatsApp</Label>
                            <Input
                                id="manual_wa"
                                v-model="manualForm.customer_whatsapp"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                placeholder="0812xxxxxxxx"
                                required
                                @input="manualForm.customer_whatsapp = manualForm.customer_whatsapp.replace(/\D/g, '')"
                            />
                            <InputError :message="manualForm.errors.customer_whatsapp" />
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="manual_address">Alamat Lengkap</Label>
                        <textarea
                            id="manual_address"
                            v-model="manualForm.customer_address"
                            rows="2"
                            placeholder="Jalan, RT/RW, desa/kelurahan, kecamatan..."
                            required
                            class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                        />
                        <InputError :message="manualForm.errors.customer_address" />
                    </div>

                    <div class="space-y-2">
                        <Label>Pilih Menu</Label>
                        <div class="divide-y rounded-lg border">
                            <div
                                v-for="menu in sessionMenus"
                                :key="menu.id"
                                class="flex items-center justify-between gap-2 px-3 py-2 text-sm"
                            >
                                <div class="flex min-w-0 items-center gap-3">
                                    <img
                                        v-if="menu.image_url"
                                        :src="menu.image_url"
                                        :alt="menu.name"
                                        class="h-11 w-11 shrink-0 rounded-md border object-cover"
                                    />
                                    <div
                                        v-else
                                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-md border bg-muted text-muted-foreground"
                                    >
                                        <UtensilsCrossed class="h-4 w-4 opacity-50" />
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium">{{ menu.name }}</p>
                                        <p class="text-xs text-muted-foreground">
                                            {{ formatCurrency(menu.price) }}
                                            <span v-if="menu.is_stock_limited"> · Stok {{ menu.stock_quantity ?? 0 }}</span>
                                        </p>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon"
                                        class="h-7 w-7"
                                        :disabled="(manualQuantities[menu.id] ?? 0) === 0"
                                        @click="manualQuantities[menu.id] = Math.max(0, (manualQuantities[menu.id] ?? 0) - 1)"
                                    >
                                        <Minus class="h-3 w-3" />
                                    </Button>
                                    <span class="w-6 text-center text-xs font-bold">{{ manualQuantities[menu.id] ?? 0 }}</span>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon"
                                        class="h-7 w-7"
                                        @click="manualQuantities[menu.id] = (manualQuantities[menu.id] ?? 0) + 1"
                                    >
                                        <Plus class="h-3 w-3" />
                                    </Button>
                                </div>
                            </div>
                        </div>
                        <p class="text-right text-sm font-bold text-emerald-500">
                            Total: {{ formatCurrency(manualTotal) }}
                        </p>
                        <InputError :message="manualForm.errors.items" />
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <Label for="manual_method">Metode Pembayaran</Label>
                            <select
                                id="manual_method"
                                v-model="manualForm.payment_method"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                            >
                                <option value="transfer">Transfer</option>
                                <option value="qris">QRIS</option>
                                <option value="cash">Tunai</option>
                            </select>
                        </div>
                        <div class="space-y-1.5">
                            <Label for="manual_status">Status Pesanan</Label>
                            <select
                                id="manual_status"
                                v-model="manualForm.order_status"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                            >
                                <option value="paid">Dibayar (Terverifikasi)</option>
                                <option value="pending_verification">Menunggu Verifikasi</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="manual_proof">Bukti Bayar</Label>
                        <Input id="manual_proof" type="file" accept=".jpg,.jpeg,.png,.pdf" required @change="handleManualProofChange" />
                        <InputError :message="manualForm.errors.proof" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="manual_notes">Catatan (Opsional)</Label>
                        <Input id="manual_notes" v-model="manualForm.notes" placeholder="Contoh: pesan via WA" />
                    </div>

                    <DialogFooter>
                        <DialogClose as-child>
                            <Button type="button" variant="outline">Batal</Button>
                        </DialogClose>
                        <Button type="submit" :disabled="manualForm.processing">
                            {{ manualForm.processing ? 'Menyimpan...' : 'Simpan Pesanan' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="previewOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Preview Bukti Bayar</DialogTitle>
                    <DialogDescription v-if="previewOrder">
                        {{ previewOrder.order_number }} · {{ previewOrder.customer_name }} ({{ formatCurrency(previewOrder.total_amount) }})
                    </DialogDescription>
                </DialogHeader>

                <div v-if="previewProofUrl" class="overflow-hidden rounded-lg border bg-muted/30 p-2">
                    <iframe
                        v-if="isPdfProof(previewOrder ? firstProofPayment(previewOrder)?.proof_path ?? null : null)"
                        :src="previewProofUrl"
                        class="h-[65vh] w-full rounded"
                    />
                    <img
                        v-else
                        :src="previewProofUrl"
                        :alt="`Bukti bayar ${previewOrder?.order_number}`"
                        class="mx-auto max-h-[65vh] w-auto rounded object-contain"
                    />
                </div>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="scanOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Scan QR Bukti Pesanan</DialogTitle>
                    <DialogDescription>
                        Arahkan kamera ke QR code pada bukti pesanan pembeli untuk mencari pesanan secara otomatis.
                    </DialogDescription>
                </DialogHeader>

                <div class="overflow-hidden rounded-lg border bg-black/5">
                    <div id="qr-reader" class="min-h-[260px] w-full" />
                </div>

                <p v-if="scanError" class="text-sm text-destructive">
                    {{ scanError }}
                </p>

                <DialogFooter>
                    <DialogClose as-child>
                        <Button type="button" variant="outline">Tutup</Button>
                    </DialogClose>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
