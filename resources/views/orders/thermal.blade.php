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
            position: relative;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 11px;
            line-height: 1.4;
            color: #000000;
            background: #FFFFFF;
            width: 54mm;
            margin: 0 auto;
            padding: 4px 2px;
        }
        .receipt-wrap {
            position: relative;
            overflow: hidden;
        }
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-32deg);
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 2px;
            color: rgba(0, 0, 0, 0.14);
            border: 2px solid rgba(0, 0, 0, 0.14);
            padding: 3px 8px;
            white-space: nowrap;
            pointer-events: none;
            z-index: 0;
        }
        .receipt-content {
            position: relative;
            z-index: 1;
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
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .btn {
            display: inline-block;
            padding: 7px 14px;
            background: #000000;
            color: #FFFFFF;
            font-family: sans-serif;
            font-size: 11px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
        }
        @media print {
            .no-print { display: none; }
            body { width: 100%; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="receipt-wrap">
    <div class="watermark">SUDAH DIAMBIL</div>
    <div class="receipt-content">
    <div class="center">
        <div class="brand">OTR DIMAS ZAENAL</div>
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
        @if ($order->customer_address)
        <tr>
            <td>Alamat</td>
            <td class="right">{{ $order->customer_address }}</td>
        </tr>
        @endif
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
        Terima kasih!<br>
        <span style="font-size: 8.5px;">© 2027 ANAS WEB DEV</span>
    </div>
    </div>
    </div>

    <div class="no-print">
        <button type="button" class="btn" onclick="window.print()">Cetak Struk</button>
        <a href="{{ url('/on-spot') }}" class="btn" style="background:#57534E;">Kembali ke Kasir</a>
    </div>

    <script>
        window.addEventListener('load', () => {
            setTimeout(() => window.print(), 250);
        });
    </script>
</body>
</html>
