<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle2, Clock, Download, PackageSearch, Search, XCircle } from '@lucide/vue';
import QRCode from 'qrcode';
import { ref } from 'vue';

interface OrderItem {
    id: number;
    item_name: string;
    quantity: number;
    subtotal: number;
}

interface StatusHistory {
    id: number;
    to_status: string;
    notes: string | null;
    changed_at: string;
}

interface Order {
    id: number;
    order_number: string;
    customer_name: string;
    customer_address: string | null;
    total_amount: number;
    status: string;
    ordered_at: string;
    notes: string | null;
    session?: { id: number; name: string; scheduled_at: string; pickup_location?: string | null } | null;
    items: OrderItem[];
    status_histories: StatusHistory[];
}

const props = defineProps<{
    searchedCode: string;
    order: Order | null;
    notFound: boolean;
}>();

const code = ref(props.searchedCode);

const statusLabels: Record<string, string> = {
    pending_payment: 'Menunggu Pembayaran',
    pending_verification: 'Menunggu Verifikasi',
    paid: 'Dibayar',
    processing: 'Diproses',
    ready_for_pickup: 'Siap Diambil',
    completed: 'Selesai',
    payment_rejected: 'Pembayaran Ditolak',
    cancelled: 'Dibatalkan',
};

const statusBadgeClass = (status: string): string => {
    if (status === 'payment_rejected' || status === 'cancelled') {
        return 'bg-red-100 text-red-700';
    }
    if (status === 'paid' || status === 'ready_for_pickup' || status === 'completed') {
        return 'bg-emerald-100 text-emerald-700';
    }
    return 'bg-amber-100 text-amber-800';
};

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

const submitSearch = () => {
    router.get(
        '/jastip/cek-pesanan',
        { order_number: code.value.trim().toUpperCase() || undefined },
        { preserveState: false },
    );
};

const downloadReceiptJpg = async () => {
    const order = props.order;
    if (!order) {
        return;
    }

    const width = 720;
    const padX = 56;
    const lineHeight = 34;

    // Generate QR code canvas containing the order number
    const qrCanvas = document.createElement('canvas');
    await QRCode.toCanvas(qrCanvas, order.order_number, {
        width: 148,
        margin: 1,
        color: {
            dark: '#111827',
            light: '#FFFFFF',
        },
    });

    // Pre-calculate exact height so nothing ever overlaps or clips
    const rows: Array<[string, string]> = [['Pemesan', order.customer_name]];
    if (order.customer_address) {
        rows.push(['Alamat', order.customer_address]);
    }
    if (order.session) {
        rows.push(['Sesi', order.session.name]);
        rows.push(['Tanggal Ambil', formatDateTime(order.session.scheduled_at)]);
        if (order.session.pickup_location) {
            rows.push(['Tempat Ambil', order.session.pickup_location]);
        }
    }
    rows.push(['Waktu Order', formatDateTime(order.ordered_at)]);
    rows.push(['Status', statusLabels[order.status] ?? order.status]);

    const headerHeight = 200;
    const infoHeight = rows.length * 32 + 30;
    const itemsHeight = 46 + order.items.length * lineHeight + 24;
    const totalHeight = 56;
    const notesHeight = order.notes ? 56 : 0;
    const qrHeight = 190;
    const footerHeight = 96;
    const height = 48 + headerHeight + infoHeight + itemsHeight + totalHeight + notesHeight + qrHeight + footerHeight;

    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const ctx = canvas.getContext('2d');
    if (!ctx) {
        return;
    }

    // Pure white background
    ctx.fillStyle = '#FFFFFF';
    ctx.fillRect(0, 0, width, height);

    // Subtle diagonal watermark
    ctx.save();
    ctx.translate(width / 2, height / 2);
    ctx.rotate(-0.42);
    ctx.textAlign = 'center';
    ctx.fillStyle = 'rgba(17, 24, 39, 0.06)';
    ctx.font = 'bold 34px -apple-system, BlinkMacSystemFont, sans-serif';
    ctx.fillText('BUKTI PESANAN', 0, -14);
    ctx.font = 'bold 20px -apple-system, BlinkMacSystemFont, sans-serif';
    ctx.fillText('BUKAN NOTA PEMBELIAN', 0, 18);
    ctx.restore();

    // Subtle outer border
    ctx.strokeStyle = '#E5E7EB';
    ctx.lineWidth = 2;
    ctx.strokeRect(24, 24, width - 48, height - 48);

    // Header
    ctx.textAlign = 'center';
    ctx.fillStyle = '#111827';
    ctx.font = 'bold 28px -apple-system, BlinkMacSystemFont, sans-serif';
    ctx.fillText('OTR DIMAS ZAENAL', width / 2, 86);

    ctx.fillStyle = '#6B7280';
    ctx.font = '14px -apple-system, BlinkMacSystemFont, sans-serif';
    ctx.fillText('BUKTI PESANAN', width / 2, 112);

    // Order number box (simple gray border)
    ctx.strokeStyle = '#D1D5DB';
    ctx.lineWidth = 1.5;
    ctx.strokeRect(padX + 60, 134, width - (padX + 60) * 2, 68);

    ctx.fillStyle = '#6B7280';
    ctx.font = '11px -apple-system, BlinkMacSystemFont, sans-serif';
    ctx.fillText('NOMOR PESANAN', width / 2, 158);

    ctx.fillStyle = '#111827';
    ctx.font = 'bold 22px ui-monospace, SFMono-Regular, Menlo, monospace';
    ctx.fillText(order.order_number, width / 2, 186);

    // Dashed divider helper
    const drawDivider = (posY: number) => {
        ctx.save();
        ctx.setLineDash([6, 5]);
        ctx.strokeStyle = '#D1D5DB';
        ctx.lineWidth = 1.5;
        ctx.beginPath();
        ctx.moveTo(padX, posY);
        ctx.lineTo(width - padX, posY);
        ctx.stroke();
        ctx.restore();
    };

    let y = 246;
    drawDivider(y - 18);

    // Info rows
    ctx.textAlign = 'left';
    for (const [label, value] of rows) {
        ctx.fillStyle = '#6B7280';
        ctx.font = '14px -apple-system, BlinkMacSystemFont, sans-serif';
        ctx.fillText(label, padX, y);

        ctx.fillStyle = '#111827';
        ctx.font = 'bold 14px -apple-system, BlinkMacSystemFont, sans-serif';
        ctx.fillText(value, padX + 140, y);
        y += 32;
    }

    y += 6;
    drawDivider(y);
    y += 34;

    // Items header
    ctx.fillStyle = '#111827';
    ctx.font = 'bold 15px -apple-system, BlinkMacSystemFont, sans-serif';
    ctx.textAlign = 'left';
    ctx.fillText('Rincian Pesanan', padX, y);
    y += 30;

    // Item rows
    for (const item of order.items) {
        ctx.textAlign = 'left';
        ctx.fillStyle = '#374151';
        ctx.font = '14px -apple-system, BlinkMacSystemFont, sans-serif';
        ctx.fillText(`${item.item_name} × ${item.quantity}`, padX, y);

        ctx.textAlign = 'right';
        ctx.fillStyle = '#111827';
        ctx.font = 'bold 14px -apple-system, BlinkMacSystemFont, sans-serif';
        ctx.fillText(formatCurrency(item.subtotal), width - padX, y);
        y += lineHeight;
    }

    y += 4;
    drawDivider(y);
    y += 34;

    // Total
    ctx.textAlign = 'left';
    ctx.fillStyle = '#111827';
    ctx.font = 'bold 18px -apple-system, BlinkMacSystemFont, sans-serif';
    ctx.fillText('TOTAL', padX, y);

    ctx.textAlign = 'right';
    ctx.font = 'bold 20px -apple-system, BlinkMacSystemFont, sans-serif';
    ctx.fillText(formatCurrency(order.total_amount), width - padX, y);
    y += 30;

    // Notes
    if (order.notes) {
        y += 12;
        ctx.textAlign = 'left';
        ctx.fillStyle = '#6B7280';
        ctx.font = '13px -apple-system, BlinkMacSystemFont, sans-serif';
        ctx.fillText(`Catatan: ${order.notes}`, padX, y);
        y += 28;
    }

    // QR Code section
    y += 18;
    drawDivider(y);
    y += 22;
    ctx.drawImage(qrCanvas, (width - qrCanvas.width) / 2, y);
    y += qrCanvas.height + 20;
    ctx.textAlign = 'center';
    ctx.fillStyle = '#B91C1C';
    ctx.font = 'bold 13px -apple-system, BlinkMacSystemFont, sans-serif';
    ctx.fillText('WAJIB DITUNJUKKAN KE KASIR SAAT PENGAMBILAN BARANG.', width / 2, y);

    // Footer
    y += 26;
    drawDivider(y);
    y += 30;
    ctx.textAlign = 'center';
    ctx.fillStyle = '#6B7280';
    ctx.font = '12.5px -apple-system, BlinkMacSystemFont, sans-serif';
    ctx.fillText('Terima kasih telah memesan di OTR DIMAS ZAENAL.', width / 2, y);
    ctx.font = '11px -apple-system, BlinkMacSystemFont, sans-serif';
    ctx.fillStyle = '#9CA3AF';
    ctx.fillText('© 2027 ANAS WEB DEV', width / 2, y + 20);

    const link = document.createElement('a');
    link.download = `bukti-pesanan-${order.order_number}.jpg`;
    link.href = canvas.toDataURL('image/jpeg', 0.92);
    link.click();
};
</script>

<template>
    <div class="flex min-h-screen flex-col overflow-x-hidden bg-[#FAF9F6] text-stone-900">
        <Head title="Cek Status Pesanan" />

        <header class="sticky top-0 z-30 border-b border-stone-200/70 bg-[#FAF9F6]/85 backdrop-blur-xl">
            <div class="mx-auto flex max-w-2xl items-center justify-between px-4 py-3 sm:px-6">
                <Link
                    href="/"
                    class="inline-flex items-center gap-1.5 rounded-full px-2 py-1 text-sm font-semibold text-stone-700 transition hover:bg-stone-100"
                >
                    <ArrowLeft class="h-4 w-4" />
                    <span>Kembali</span>
                </Link>
                <span class="text-xs font-bold text-emerald-700">Cek Status Pesanan</span>
            </div>
        </header>

        <main class="mx-auto w-full max-w-2xl flex-1 space-y-6 px-4 py-8 sm:px-6">
            <section class="space-y-2 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-md shadow-emerald-500/25">
                    <PackageSearch class="h-6 w-6" />
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight text-stone-900 sm:text-3xl">
                    Lacak Pesananmu
                </h1>
                <p class="text-sm text-stone-500">
                    Masukkan kode pesanan (contoh: <span class="font-mono font-semibold text-stone-700">JST-20261230-XXXXXX</span>).
                </p>
            </section>

            <form class="flex gap-2 rounded-2xl border border-stone-200 bg-white p-2 shadow-sm" @submit.prevent="submitSearch">
                <div class="relative flex-1">
                    <Search class="absolute top-2.5 left-3 h-4 w-4 text-stone-400" />
                    <input
                        v-model="code"
                        type="text"
                        placeholder="Masukkan kode pesanan..."
                        required
                        class="block w-full rounded-xl border-0 bg-transparent py-2 pr-3 pl-9 font-mono text-sm uppercase text-stone-900 placeholder:font-sans placeholder:normal-case placeholder:text-stone-400 focus:outline-none"
                    />
                </div>
                <button
                    type="submit"
                    class="shrink-0 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 px-5 py-2 text-sm font-bold text-white shadow-sm transition hover:from-emerald-500 hover:to-teal-500 active:scale-[0.98]"
                >
                    Cek
                </button>
            </form>

            <!-- Not Found -->
            <div v-if="notFound" class="rounded-3xl border border-red-200 bg-white p-8 text-center shadow-sm">
                <XCircle class="mx-auto mb-3 h-10 w-10 text-red-400" />
                <h2 class="text-base font-bold text-stone-900">Pesanan tidak ditemukan</h2>
                <p class="mt-1 text-sm text-stone-500">
                    Kode <span class="font-mono font-semibold text-stone-700">{{ searchedCode }}</span> tidak ada di sistem. Pastikan penulisan sudah benar.
                </p>
            </div>

            <!-- Order Found -->
            <div v-if="order" class="space-y-5">
                <div class="rounded-3xl border border-stone-200/80 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Kode Pesanan</p>
                            <p class="mt-0.5 font-mono text-xl font-extrabold tracking-wide text-stone-900">
                                {{ order.order_number }}
                            </p>
                            <p class="mt-1 text-sm text-stone-500">
                                {{ order.customer_name }}
                                <span v-if="order.session"> · {{ order.session.name }}</span>
                            </p>
                            <p v-if="order.session" class="mt-1 text-xs font-medium text-stone-600">
                                Tanggal Ambil: <span class="font-bold text-stone-900">{{ formatDateTime(order.session.scheduled_at) }}</span>
                                <span v-if="order.session.pickup_location"> · {{ order.session.pickup_location }}</span>
                            </p>
                        </div>
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold"
                            :class="statusBadgeClass(order.status)"
                        >
                            <CheckCircle2 v-if="order.status === 'paid' || order.status === 'ready_for_pickup' || order.status === 'completed'" class="h-3.5 w-3.5" />
                            <Clock v-else class="h-3.5 w-3.5" />
                            {{ statusLabels[order.status] ?? order.status }}
                        </span>
                    </div>

                    <div class="mt-4 space-y-2 border-t border-stone-100 pt-4 text-sm">
                        <div v-for="item in order.items" :key="item.id" class="flex justify-between gap-2 text-stone-700">
                            <span>{{ item.item_name }} × {{ item.quantity }}</span>
                            <span class="font-semibold">{{ formatCurrency(item.subtotal) }}</span>
                        </div>
                        <div class="flex justify-between border-t border-stone-100 pt-2.5 text-base font-extrabold text-emerald-800">
                            <span>Total</span>
                            <span>{{ formatCurrency(order.total_amount) }}</span>
                        </div>
                    </div>

                    <p class="mt-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-center text-xs font-bold leading-relaxed text-red-700 sm:text-sm">
                        ⚠️ WAJIB download atau simpan bukti pesanan ini dan tunjukkan ke kasir saat pengambilan barang.
                    </p>

                    <button
                        type="button"
                        class="mt-3 flex w-full items-center justify-center gap-2 rounded-2xl bg-stone-900 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-stone-800 active:scale-[0.98]"
                        @click="downloadReceiptJpg"
                    >
                        <Download class="h-4 w-4" />
                        Download Bukti Pesanan (JPG)
                    </button>
                </div>

                <!-- Status Timeline -->
                <div class="rounded-3xl border border-stone-200/80 bg-white p-6 shadow-sm">
                    <h2 class="mb-4 text-base font-extrabold text-stone-900">Riwayat Status</h2>
                    <ol class="space-y-4">
                        <li
                            v-for="(history, idx) in order.status_histories"
                            :key="history.id"
                            class="relative border-l-2 pl-4"
                            :class="idx === 0 ? 'border-emerald-500' : 'border-stone-200'"
                        >
                            <span
                                class="absolute top-1 -left-[7px] h-3 w-3 rounded-full"
                                :class="idx === 0 ? 'bg-emerald-500 ring-4 ring-emerald-100' : 'bg-stone-300'"
                            />
                            <p class="text-sm font-bold text-stone-900">
                                {{ statusLabels[history.to_status] ?? history.to_status }}
                            </p>
                            <p v-if="history.notes" class="mt-0.5 text-xs text-stone-600">{{ history.notes }}</p>
                            <p class="mt-0.5 text-[11px] text-stone-400">{{ formatDateTime(history.changed_at) }}</p>
                        </li>
                    </ol>
                </div>
            </div>
        </main>

        <footer class="mt-auto border-t border-stone-200/70 bg-white/50 py-6 text-center text-xs text-stone-500">
            © 2027 <span class="font-bold text-stone-700">ANAS WEB DEV</span>. All rights reserved.
        </footer>
    </div>
</template>
