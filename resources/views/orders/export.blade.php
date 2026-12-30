<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 12px; }
        th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; }
        th { background-color: #065f46; color: #ffffff; font-weight: bold; }
        .num { text-align: right; }
        .center { text-align: center; }
        .section { background-color: #ecfdf5; font-weight: bold; color: #065f46; }
        .total { background-color: #f3f4f6; font-weight: bold; }
    </style>
</head>
<body>
    <h3>Laporan Pesanan (Sudah Bayar) — {{ $session->name }}</h3>
    <p>Diekspor pada: {{ now()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB</p>

    <br>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>No. Pesanan</th>
                <th>Pemesan</th>
                <th>WhatsApp</th>
                <th>Sumber</th>
                <th>Status</th>
                <th>Daftar Pesanan</th>
                <th class="num">Total (Rp)</th>
                <th>Waktu Order</th>
            </tr>
        </thead>
        <tbody>
            @php $grandTotal = 0; @endphp
            @forelse ($orders as $index => $order)
                @php $grandTotal += $order->total_amount; @endphp
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $order->order_number }}</td>
                    <td>{{ $order->customer_name }}</td>
                    <td>{{ $order->customer_whatsapp ?? '-' }}</td>
                    <td>{{ $order->source->label() }}</td>
                    <td>{{ $order->status->label() }}</td>
                    <td>
                        {{ $order->items->map(fn ($item) => "{$item->item_name} ({$item->quantity})")->implode(', ') }}
                    </td>
                    <td class="num">{{ $order->total_amount }}</td>
                    <td>{{ $order->ordered_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="center">Belum ada pesanan yang sudah dibayar.</td>
                </tr>
            @endforelse
            <tr class="total">
                <td colspan="7" class="num">TOTAL PENJUALAN</td>
                <td class="num">{{ $grandTotal }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <br><br>
    <table>
        <thead>
            <tr>
                <th colspan="2" class="section">Rekap Jumlah Pesanan per Menu</th>
            </tr>
            <tr>
                <th>Nama Menu</th>
                <th class="num">Total Porsi</th>
            </tr>
        </thead>
        <tbody>
            @php $totalQty = 0; @endphp
            @forelse ($menuTotals as $menuName => $qty)
                @php $totalQty += $qty; @endphp
                <tr>
                    <td>{{ $menuName }}</td>
                    <td class="num">{{ $qty }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="2" class="center">Tidak ada data menu.</td>
                </tr>
            @endforelse
            <tr class="total">
                <td>TOTAL KESELURUHAN PORSI</td>
                <td class="num">{{ $totalQty }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
