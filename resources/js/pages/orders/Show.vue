<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle2, FileText, XCircle } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

interface OrderItem {
    id: number;
    item_name: string;
    unit_price: number;
    quantity: number;
    subtotal: number;
}

interface Payment {
    id: number;
    method: string;
    amount: number;
    status: 'pending' | 'verified' | 'rejected';
    proof_path: string | null;
    notes: string | null;
    verified_at: string | null;
    verifier?: { id: number; name: string } | null;
}

interface StatusHistory {
    id: number;
    from_status: string | null;
    to_status: string;
    notes: string | null;
    changed_at: string;
    changer?: { id: number; name: string } | null;
}

interface Order {
    id: number;
    order_number: string;
    source: 'jastip' | 'on_spot';
    customer_name: string;
    customer_whatsapp: string | null;
    total_amount: number;
    status: string;
    notes: string | null;
    ordered_at: string;
    session?: { id: number; name: string; scheduled_at: string } | null;
    items: OrderItem[];
    payments: Payment[];
    status_histories: StatusHistory[];
}

interface NextStatus {
    value: string;
    label: string;
}

const props = defineProps<{
    order: Order;
    allowedNextStatuses: NextStatus[];
}>();

const verifyNotes = ref('');
const statusForm = useForm({
    status: props.allowedNextStatuses[0]?.value ?? '',
    notes: '',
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

const verifyPayment = (payment: Payment, decision: 'verified' | 'rejected') => {
    if (decision === 'rejected' && !verifyNotes.value.trim()) {
        toast.error('Alasan penolakan wajib diisi.');
        return;
    }

    useForm({
        decision,
        notes: verifyNotes.value,
    }).post(`/orders/${props.order.id}/payments/${payment.id}/verify`, {
        onSuccess: () => {
            verifyNotes.value = '';
            toast.success(decision === 'verified' ? 'Pembayaran disetujui!' : 'Pembayaran ditolak.');
        },
        onError: (errors) => {
            toast.error(errors.notes ?? errors.status ?? 'Gagal memverifikasi pembayaran.');
        },
    });
};

const submitStatus = () => {
    statusForm.post(`/orders/${props.order.id}/status`, {
        onSuccess: () => {
            statusForm.notes = '';
            toast.success('Status pesanan diperbarui!');
        },
        onError: (errors) => {
            toast.error(errors.status ?? 'Gagal memperbarui status.');
        },
    });
};
</script>

<template>
    <div class="space-y-6 p-6">
        <Head :title="`Pesanan ${order.order_number}`" />

        <div class="space-y-1">
            <Link href="/orders" class="inline-flex items-center text-sm text-muted-foreground hover:text-foreground">
                <ArrowLeft class="mr-1 h-4 w-4" />
                Kembali ke daftar pesanan
            </Link>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-mono text-2xl font-bold tracking-tight">{{ order.order_number }}</h1>
                <Badge>{{ statusLabels[order.status] ?? order.status }}</Badge>
                <Badge variant="outline">{{ order.source === 'jastip' ? 'Jastip' : 'On the Spot' }}</Badge>
            </div>
            <p class="text-sm text-muted-foreground">
                {{ order.customer_name }}
                <span v-if="order.customer_whatsapp"> · WA: {{ order.customer_whatsapp }}</span>
                <span v-if="order.session"> · Sesi: {{ order.session.name }}</span>
                · {{ formatDateTime(order.ordered_at) }}
            </p>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <section class="rounded-lg border bg-card p-5">
                    <h2 class="mb-3 text-lg font-semibold">Rincian Item</h2>
                    <div class="divide-y text-sm">
                        <div v-for="item in order.items" :key="item.id" class="flex justify-between py-2.5">
                            <div>
                                <p class="font-medium">{{ item.item_name }}</p>
                                <p class="text-xs text-muted-foreground">
                                    {{ formatCurrency(item.unit_price) }} × {{ item.quantity }}
                                </p>
                            </div>
                            <span class="font-medium">{{ formatCurrency(item.subtotal) }}</span>
                        </div>
                        <div class="flex justify-between pt-3 text-base font-bold">
                            <span>Total</span>
                            <span>{{ formatCurrency(order.total_amount) }}</span>
                        </div>
                    </div>
                    <p v-if="order.notes" class="mt-3 border-t pt-3 text-sm text-muted-foreground">
                        Catatan: {{ order.notes }}
                    </p>
                </section>

                <section class="space-y-4 rounded-lg border bg-card p-5">
                    <h2 class="text-lg font-semibold">Pembayaran & Bukti Transfer</h2>
                    <div v-for="payment in order.payments" :key="payment.id" class="space-y-3 rounded-lg border p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                            <div>
                                <span class="font-medium uppercase">{{ payment.method }}</span>
                                <span class="ml-2 text-muted-foreground">{{ formatCurrency(payment.amount) }}</span>
                            </div>
                            <Badge :variant="payment.status === 'verified' ? 'default' : payment.status === 'rejected' ? 'destructive' : 'secondary'">
                                {{ payment.status === 'verified' ? 'Terverifikasi' : payment.status === 'rejected' ? 'Ditolak' : 'Menunggu Verifikasi' }}
                            </Badge>
                        </div>

                        <div v-if="payment.proof_path">
                            <Button variant="outline" size="sm" as-child>
                                <a :href="`/orders/payments/${payment.id}/proof`" target="_blank" rel="noopener">
                                    <FileText class="mr-2 h-4 w-4" />
                                    Lihat Bukti Transfer (Privat)
                                </a>
                            </Button>
                        </div>

                        <div v-if="payment.verifier" class="text-xs text-muted-foreground">
                            Diverifikasi oleh {{ payment.verifier.name }}
                            <span v-if="payment.verified_at"> pada {{ formatDateTime(payment.verified_at) }}</span>
                            <p v-if="payment.notes" class="mt-1">Catatan: {{ payment.notes }}</p>
                        </div>

                        <div v-if="payment.status === 'pending' && order.status === 'pending_verification'" class="space-y-3 border-t pt-3">
                            <div class="space-y-1.5">
                                <Label for="verify_notes">Catatan / Alasan (wajib jika menolak)</Label>
                                <textarea
                                    id="verify_notes"
                                    v-model="verifyNotes"
                                    rows="2"
                                    class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                                    placeholder="Catatan verifikasi..."
                                />
                            </div>
                            <div class="flex gap-2">
                                <Button size="sm" @click="verifyPayment(payment, 'verified')">
                                    <CheckCircle2 class="mr-1.5 h-4 w-4" />
                                    Setujui Pembayaran
                                </Button>
                                <Button size="sm" variant="destructive" @click="verifyPayment(payment, 'rejected')">
                                    <XCircle class="mr-1.5 h-4 w-4" />
                                    Tolak Pembayaran
                                </Button>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <div class="space-y-6">
                <section v-if="allowedNextStatuses.length > 0" class="space-y-4 rounded-lg border bg-card p-5">
                    <h2 class="text-lg font-semibold">Ubah Status Pesanan</h2>
                    <form class="space-y-3" @submit.prevent="submitStatus">
                        <div class="space-y-1.5">
                            <Label for="next_status">Status Berikutnya</Label>
                            <select
                                id="next_status"
                                v-model="statusForm.status"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                            >
                                <option v-for="option in allowedNextStatuses" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </option>
                            </select>
                            <InputError :message="statusForm.errors.status" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="status_notes">Catatan (Opsional)</Label>
                            <textarea
                                id="status_notes"
                                v-model="statusForm.notes"
                                rows="2"
                                class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                            />
                        </div>

                        <Button type="submit" class="w-full" :disabled="statusForm.processing">
                            Simpan Status
                        </Button>
                    </form>
                </section>

                <section class="space-y-3 rounded-lg border bg-card p-5">
                    <h2 class="text-lg font-semibold">Riwayat Status</h2>
                    <ol class="space-y-3 text-sm">
                        <li v-for="history in order.status_histories" :key="history.id" class="border-l-2 border-muted pl-3">
                            <p class="font-medium">{{ statusLabels[history.to_status] ?? history.to_status }}</p>
                            <p v-if="history.notes" class="text-xs text-muted-foreground">{{ history.notes }}</p>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                {{ history.changer?.name ?? 'Pembeli' }} · {{ formatDateTime(history.changed_at) }}
                            </p>
                        </li>
                    </ol>
                </section>
            </div>
        </div>
    </div>
</template>
