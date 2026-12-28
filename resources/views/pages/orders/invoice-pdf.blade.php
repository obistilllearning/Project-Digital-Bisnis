<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $order->order_number }}</title>
    {{-- DomPDF: hindari flexbox/grid, pakai tabel untuk layout. --}}
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1F2937; margin: 0; }
        .brand { font-size: 22px; font-weight: bold; color: #1D4ED8; }
        .muted { color: #6B7280; }
        .right { text-align: right; }
        .center { text-align: center; }
        table { width: 100%; border-collapse: collapse; }
        .header td { vertical-align: top; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 10px; font-size: 10px; font-weight: bold; background: #D1FAE5; color: #059669; }
        .badge.refunded { background: #E0F2FE; color: #0284C7; }
        .badge.cancelled { background: #FEE2E2; color: #DC2626; }
        .badge.pending { background: #FEF3C7; color: #D97706; }
        .items { margin-top: 24px; }
        .items th { background: #EFF6FF; color: #1D4ED8; text-transform: uppercase; font-size: 10px; padding: 8px; text-align: left; }
        .items td { padding: 8px; border-bottom: 1px solid #E5E7EB; }
        .summary { width: 45%; margin-left: 55%; margin-top: 16px; }
        .summary td { padding: 5px 8px; }
        .total td { font-size: 14px; font-weight: bold; border-top: 2px solid #1F2937; }
        .footer { margin-top: 48px; font-size: 10px; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <div class="brand">{{ config('pos.store_name') }}</div>
                <div class="muted">{{ config('pos.store_address') }}</div>
                @if (config('pos.store_phone'))<div class="muted">{{ __('Telp') }} {{ config('pos.store_phone') }}</div>@endif
            </td>
            <td class="right">
                <div style="font-size:18px;font-weight:bold">INVOICE</div>
                <div><strong>{{ $order->order_number }}</strong></div>
                <div class="muted">{{ formatDate($order->transaction_time, 'd F Y, H:i') }}</div>
                <div style="margin-top:6px"><span class="badge {{ $order->status }}">{{ $order->statusLabel() }}</span></div>
            </td>
        </tr>
    </table>

    <table style="margin-top:20px">
        <tr>
            <td>
                <div class="muted">{{ __('Kepada') }}</div>
                <strong>{{ $order->customer_name ?: __('Pelanggan Umum') }}</strong>
            </td>
            <td class="right">
                <div class="muted">{{ __('Kasir') }}</div>
                <strong>{{ $order->kasir->name ?? '-' }}</strong>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width:5%">#</th>
                <th>{{ __('Produk') }}</th>
                <th class="right" style="width:18%">{{ __('Harga') }}</th>
                <th class="center" style="width:8%">{{ __('Qty') }}</th>
                <th class="right" style="width:20%">{{ __('Subtotal') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($orderItems as $i => $it)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $it->product->name ?? __('[produk dihapus]') }}</td>
                    <td class="right">{{ rupiah($it->quantity ? $it->total_price / $it->quantity : 0) }}</td>
                    <td class="center">{{ $it->quantity }}</td>
                    <td class="right">{{ rupiah($it->total_price) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary">
        <tr><td class="muted">{{ __('Subtotal') }}</td><td class="right">{{ rupiah($order->subtotal) }}</td></tr>
        @if ($order->discount > 0)<tr><td class="muted">{{ __('Diskon') }}</td><td class="right">-{{ rupiah($order->discount) }}</td></tr>@endif
        @forelse ($order->taxes as $t)<tr><td class="muted">{{ $t->pivot->name }}</td><td class="right">{{ rupiah($t->pivot->amount) }}</td></tr>
        @empty @if ($order->tax > 0)<tr><td class="muted">{{ __('Pajak') }}</td><td class="right">{{ rupiah($order->tax) }}</td></tr>@endif
        @endforelse
        <tr class="total"><td>{{ __('Total') }}</td><td class="right">{{ rupiah($order->total_price) }}</td></tr>
        <tr><td class="muted">{{ __('Pembayaran') }}</td><td class="right">{{ $order->paymentLabel() }}</td></tr>
        @if ($order->amount_paid > 0)
            <tr><td class="muted">{{ __('Dibayar') }}</td><td class="right">{{ rupiah($order->amount_paid) }}</td></tr>
            <tr><td class="muted">{{ __('Kembalian') }}</td><td class="right">{{ rupiah($order->change_amount) }}</td></tr>
        @endif
    </table>

    <div class="footer muted">
        {{ config('pos.receipt_footer') }}<br>
        {{ __('Dokumen ini dibuat otomatis pada :date.', ['date' => formatDate(now())]) }}
    </div>
</body>
</html>
