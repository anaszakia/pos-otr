<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk Thermal - {{ $order->order_number }}</title>
    <style>
        @page {
            size: 58mm auto;
            margin: 2mm;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 11px;
            line-height: 1.4;
            color: #000000;
            background: #FFFFFF;
            width: 54mm;
            margin: 0 auto;
            padding: 4px 2px;
        }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .brand { font-size: 14px; font-weight: bold; letter-spacing: 0.5px; }
        .small { font-size: 9.5px; }
        .divider {
            border-top: 1px dashed #000000;
            margin: 6px 0;
        }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 1.5px 0; }
        .total-row td { font-size: 12.5px; font-weight: bold; padding-top: 4px; }
        .no-print {
            margin-top: 14px;
            text-align: center;
        }
        .btn {
            display: inline-block;
            padding: 6px 14px;
            background: #000000;
            color: #FFFFFF;
            font-family: sans-serif;
            font-size: 11px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        @media print {
            .no-print { display: none; }
            body { width: 100%; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="center">
        <div class="brand">OTR JASTIP</div>
        <div class="small">Struk Pesanan</div>
        @if ($order->session)
            <div class="small">{{ $order->session->name }}</div>
        @endif
    </div>

    <div class="divider"></div>

    <table class="small">
        <tr>
            <td>No</td>
            <td class="right bold">{{ $order->order_number }}</td>
        </tr>
        <tr>
            <td>Tgl</td>
            <td class="right">{{ $order->ordered_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td>Nama</td>
            <td class="right bold">{{ $order->customer_name }}</td>
        </tr>
        @if ($order->customer_whatsapp)
        <tr>
            <td>WA</td>
            <td class="right">{{ $order->customer_whatsapp }}</td>
        </tr>
        @endif
        <tr>
            <td>Status</td>
            <td class="right">{{ $order->status->label() }}</td>
        </tr>
    </table>

    <div class="divider"></div>

    <table>
        @foreach ($order->items as $item)
        <tr>
            <td colspan="2" class="bold">{{ $item->item_name }}</td>
        </tr>
        <tr class="small">
            <td>{{ $item->quantity }} x {{ number_format($item->unit_price, 0, ',', '.') }}</td>
            <td class="right">{{ number_format($item->subtotal, 0, ',', '.') }}</td>
        </tr>
        @endforeach
    </table>

    <div class="divider"></div>

    <table>
        <tr class="total-row">
            <td>TOTAL</td>
            <td class="right">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
        </tr>
    </table>

    @if ($order->notes)
    <div class="divider"></div>
    <div class="small">Cat: {{ $order->notes }}</div>
    @endif

    <div class="divider"></div>

    <div class="center small">
        Ambil sendiri di lokasi penjual<br>
        Terima kasih!
    </div>

    <div class="no-print" style="display:flex; flex-direction:column; gap:8px;">
        <button type="button" class="btn" style="background:#059669;" onclick="printViaBluetooth()">
            Cetak Bluetooth (Thermal)
        </button>
        <button type="button" class="btn" onclick="window.print()">Cetak via Browser / Print</button>
        <a href="{{ url('/on-spot') }}" class="btn" style="background:#57534E; text-decoration:none;">
            Kembali ke Kasir
        </a>
        <p id="bt-status" class="small" style="color:#57534E; margin-top:4px;"></p>
    </div>

    <script>
        const receiptLines = @json([
            'brand' => 'OTR JASTIP',
            'session' => $order->session?->name ?? '',
            'order_number' => $order->order_number,
            'date' => $order->ordered_at->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
            'customer' => $order->customer_name,
            'whatsapp' => $order->customer_whatsapp ?? '',
            'status' => $order->status->label(),
            'items' => $order->items->map(fn ($item) => [
                'name' => $item->item_name,
                'qty' => $item->quantity,
                'price' => number_format($item->unit_price, 0, ',', '.'),
                'subtotal' => number_format($item->subtotal, 0, ',', '.'),
            ])->values()->all(),
            'total' => number_format($order->total_amount, 0, ',', '.'),
            'notes' => $order->notes ?? '',
        ]);

        async function printViaBluetooth() {
            const statusEl = document.getElementById('bt-status');
            if (!navigator.bluetooth) {
                statusEl.textContent = 'Browser ini tidak mendukung Web Bluetooth. Gunakan Chrome di Android/Desktop atau tombol Cetak via Browser.';
                return;
            }

            try {
                statusEl.textContent = 'Mencari printer thermal Bluetooth...';
                const device = await navigator.bluetooth.requestDevice({
                    acceptAllDevices: true,
                    optionalServices: [
                        '000018f0-0000-1000-8000-00805f9b34fb',
                        '0000ff00-0000-1000-8000-00805f9b34fb',
                        '49535343-fe7d-4ae5-8fa9-9fafd205e455',
                    ],
                });

                statusEl.textContent = 'Menghubungkan ke ' + (device.name || 'printer') + '...';
                const server = await device.gatt.connect();
                const services = await server.getPrimaryServices();

                let characteristic = null;
                for (const service of services) {
                    const chars = await service.getCharacteristics();
                    for (const ch of chars) {
                        if (ch.properties.write || ch.properties.writeWithoutResponse) {
                            characteristic = ch;
                            break;
                        }
                    }
                    if (characteristic) break;
                }

                if (!characteristic) {
                    throw new Error('Karakteristik tulis printer tidak ditemukan.');
                }

                const sep = '--------------------------------\n';
                let text = '';
                text += '\x1B\x40'; // Init printer
                text += '\x1B\x61\x01'; // Center
                text += '\x1B\x45\x01' + receiptLines.brand + '\n\x1B\x45\x00';
                text += 'Struk Pesanan\n';
                if (receiptLines.session) text += receiptLines.session + '\n';
                text += sep;
                text += '\x1B\x61\x00'; // Left
                text += 'No   : ' + receiptLines.order_number + '\n';
                text += 'Tgl  : ' + receiptLines.date + '\n';
                text += 'Nama : ' + receiptLines.customer + '\n';
                if (receiptLines.whatsapp) text += 'WA   : ' + receiptLines.whatsapp + '\n';
                text += 'Stat : ' + receiptLines.status + '\n';
                text += sep;
                for (const item of receiptLines.items) {
                    text += item.name + '\n';
                    text += item.qty + ' x ' + item.price + ' = Rp ' + item.subtotal + '\n';
                }
                text += sep;
                text += '\x1B\x45\x01TOTAL: Rp ' + receiptLines.total + '\n\x1B\x45\x00';
                if (receiptLines.notes) {
                    text += sep + 'Cat: ' + receiptLines.notes + '\n';
                }
                text += sep;
                text += '\x1B\x61\x01Ambil sendiri di lokasi penjual\nTerima kasih!\n\n\n\n';

                const encoder = new TextEncoder();
                const data = encoder.encode(text);
                const chunkSize = 100;
                for (let i = 0; i < data.length; i += chunkSize) {
                    const chunk = data.slice(i, i + chunkSize);
                    if (characteristic.properties.writeWithoutResponse) {
                        await characteristic.writeValueWithoutResponse(chunk);
                    } else {
                        await characteristic.writeValue(chunk);
                    }
                }

                statusEl.textContent = 'Struk berhasil dikirim ke ' + (device.name || 'printer') + '!';
            } catch (err) {
                statusEl.textContent = 'Gagal cetak Bluetooth: ' + (err?.message || err);
            }
        }
    </script>
</body>
</html>
