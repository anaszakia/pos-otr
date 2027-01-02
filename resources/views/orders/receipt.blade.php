<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Bukti Pesanan - {{ $order->order_number }}</title>
    <style>
        @page { margin: 0; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #1C1917;
            background: #FFFFFF;
            font-size: 11px;
            line-height: 1.5;
        }
        .header {
            background-color: #064E3B;
            color: #FFFFFF;
            padding: 26px 28px 22px 28px;
        }
        .header-table { width: 100%; border-collapse: collapse; }
        .brand { font-size: 18px; font-weight: bold; letter-spacing: 0.5px; color: #FFFFFF; }
        .tagline { font-size: 9px; color: #A7F3D0; margin-top: 2px; }
        .doc-type { text-align: right; font-size: 10px; color: #A7F3D0; text-transform: uppercase; letter-spacing: 1px; }
        .doc-number { text-align: right; font-size: 14px; font-weight: bold; color: #FFFFFF; margin-top: 2px; }
        .accent-bar { height: 4px; background-color: #F59E0B; width: 100%; }

        .body { padding: 22px 28px; }

        .status-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
            background-color: #F5F5F4;
            border: 1px solid #E7E5E4;
            border-radius: 6px;
        }
        .status-box td { padding: 10px 14px; vertical-align: middle; }
        .status-label { font-size: 9px; color: #78716C; text-transform: uppercase; letter-spacing: 0.6px; }
        .status-value { font-size: 11px; font-weight: bold; color: #92400E; margin-top: 2px; }
        .date-value { font-size: 11px; font-weight: bold; color: #1C1917; margin-top: 2px; text-align: right; }

        .section-title {
            font-size: 9px;
            font-weight: bold;
            color: #059669;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 8px;
        }

        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .info-table td { padding: 4px 0; vertical-align: top; }
        .info-key { font-size: 9px; color: #78716C; }
        .info-val { font-size: 11px; font-weight: bold; color: #1C1917; margin-top: 1px; }

        .items-table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        .items-table th {
            background-color: #ECFDF5;
            color: #065F46;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 8px 10px;
            text-align: left;
            border-bottom: 1.5px solid #A7F3D0;
        }
        .items-table th.right, .items-table td.right { text-align: right; }
        .items-table th.center, .items-table td.center { text-align: center; }
        .items-table td {
            padding: 9px 10px;
            border-bottom: 1px solid #F5F5F4;
            font-size: 10.5px;
            color: #292524;
        }
        .items-table tr.alt td { background-color: #FAFAF9; }

        .total-table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        .total-box {
            background-color: #064E3B;
            color: #FFFFFF;
            padding: 12px 14px;
            border-radius: 6px;
        }
        .total-label { font-size: 11px; color: #A7F3D0; font-weight: bold; text-transform: uppercase; }
        .total-amount { font-size: 16px; color: #FFFFFF; font-weight: bold; text-align: right; }

        .notes-box {
            margin-top: 16px;
            padding: 10px 12px;
            background-color: #FFFBEB;
            border-left: 3px solid #F59E0B;
            font-size: 10px;
            color: #78350F;
        }

        .footer {
            margin-top: 26px;
            padding-top: 14px;
            border-top: 1px dashed #D6D3D1;
            text-align: center;
            color: #78716C;
            font-size: 9.5px;
            line-height: 1.6;
        }
        .footer strong { color: #1C1917; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <div class="brand">OTR DIMAS ZAENAL</div>
                    <div class="tagline">Layanan Pemesanan Makanan Terjadwal</div>
                </td>
                <td>
                    <div class="doc-type">Bukti Pesanan</div>
                    <div class="doc-number">{{ $order->order_number }}</div>
                </td>
            </tr>
        </table>
    </div>
    <div class="accent-bar"></div>

    <div class="body">
        <table class="status-box">
            <tr>
                <td>
                    <div class="status-label">Status Pesanan</div>
                    <div class="status-value">{{ $order->status->label() }}</div>
                </td>
                <td style="text-align: right;">
                    <div class="status-label">Tanggal Pemesanan</div>
                    <div class="date-value">{{ $order->ordered_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB</div>
                </td>
            </tr>
        </table>

        <div class="section-title">Informasi Pemesan</div>
        <table class="info-table">
            <tr>
                <td style="width: 50%;">
                    <div class="info-key">Nama Pemesan</div>
                    <div class="info-val">{{ $order->customer_name }}</div>
                </td>
                <td style="width: 50%;">
                    <div class="info-key">No. WhatsApp</div>
                    <div class="info-val">{{ $order->customer_whatsapp ?? '-' }}</div>
                </td>
            </tr>
            @if ($order->session)
            <tr>
                <td style="padding-top: 8px;">
                    <div class="info-key">Sesi Jastip</div>
                    <div class="info-val">{{ $order->session->name }}</div>
                </td>
                <td style="padding-top: 8px;">
                    <div class="info-key">Jadwal Pengambilan</div>
                    <div class="info-val">{{ $order->session->scheduled_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB</div>
                </td>
            </tr>
            @endif
        </table>

        <div class="section-title">Rincian Pesanan</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 48%;">Menu</th>
                    <th class="center" style="width: 12%;">Qty</th>
                    <th class="right" style="width: 20%;">Harga</th>
                    <th class="right" style="width: 20%;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $index => $item)
                <tr class="{{ $index % 2 === 1 ? 'alt' : '' }}">
                    <td><strong>{{ $item->item_name }}</strong></td>
                    <td class="center">{{ $item->quantity }}</td>
                    <td class="right">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                    <td class="right"><strong>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</strong></td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <table class="total-table">
            <tr>
                <td class="total-box" style="width: 50%;">
                    <span class="total-label">Total Pembayaran</span>
                </td>
                <td class="total-box" style="width: 50%; text-align: right;">
                    <span class="total-amount">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                </td>
            </tr>
        </table>

        @if ($order->notes)
        <div class="notes-box">
            <strong>Catatan Pemesan:</strong> {{ $order->notes }}
        </div>
        @endif

        <div class="footer">
            <strong>Pengambilan dilakukan sendiri di lokasi penjual.</strong><br>
            Mohon tunjukkan bukti pesanan PDF ini saat mengambil pesanan.<br>
            Terima kasih telah mempercayakan pesanan Anda kepada <strong>OTR DIMAS ZAENAL</strong>.
        </div>
    </div>
</body>
</html>
