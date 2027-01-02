<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Check, CheckCircle2, Clock, Copy, Download, ShoppingBag } from '@lucide/vue';
import QRCode from 'qrcode';
import { ref } from 'vue';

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
    customer_address: string | null;
    total_amount: number;
    status: string;
    ordered_at: string;
    notes: string | null;
    session?: {
        id: number;
        name: string;
        scheduled_at: string;
        pickup_location?: string | null;
    } | null;
    items: OrderItem[];
}

const props = defineProps<{
    order: Order;
}>();

const copied = ref(false);

const copyOrderNumber = async () => {
    try {
        await navigator.clipboard.writeText(props.order.order_number);
    } catch {
        const input = document.createElement('input');
        input.value = props.order.order_number;
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        document.body.removeChild(input);
    }
    copied.value = true;
    setTimeout(() => {
        copied.value = false;
    }, 2000);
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

const downloadReceiptJpg = async () => {
    const order = props.order;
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
    if (order.customer_whatsapp) {
        rows.push(['WhatsApp', order.customer_whatsapp]);
    }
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
        <Head :title="`Konfirmasi Pesanan ${order.order_number}`" />

        <div class="mx-auto w-full max-w-xl flex-1 space-y-5 px-4 py-10 sm:py-16">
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
                    <div class="mt-0.5 flex items-center gap-2.5">
                        <span class="break-all font-mono text-lg font-extrabold tracking-wider text-stone-900 sm:text-xl">
                            {{ order.order_number }}
                        </span>
                        <button
                            type="button"
                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-stone-200 bg-white text-stone-500 transition hover:border-stone-300 hover:bg-stone-100 hover:text-stone-900 active:scale-95"
                            :title="copied ? 'Disalin!' : 'Salin nomor pesanan'"
                            @click="copyOrderNumber"
                        >
                            <Check v-if="copied" class="h-4 w-4 text-emerald-600" />
                            <Copy v-else class="h-4 w-4" />
                        </button>
                    </div>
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
                    <div v-if="order.session?.pickup_location">
                        <span class="text-xs text-stone-400">Tempat Pengambilan</span>
                        <p class="font-semibold text-stone-900">{{ order.session.pickup_location }}</p>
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
                    <p class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-center text-xs font-bold leading-relaxed text-red-700 sm:text-sm">
                        ⚠️ WAJIB download atau simpan bukti pesanan ini dan tunjukkan ke kasir saat pengambilan barang.
                    </p>
                    <button
                        type="button"
                        class="flex w-full items-center justify-center gap-2 rounded-2xl bg-stone-900 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-stone-800 active:scale-[0.98]"
                        @click="downloadReceiptJpg"
                    >
                        <Download class="h-4 w-4" />
                        Download Bukti Pesanan (JPG)
                    </button>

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

        <footer class="mt-auto border-t border-stone-200/70 bg-white/50 py-6 text-center text-xs text-stone-500">
            © 2027 <span class="font-bold text-stone-700">ANAS WEB DEV</span>. All rights reserved.
        </footer>
    </div>
</template>
