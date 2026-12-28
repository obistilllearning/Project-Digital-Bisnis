<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ __('Struk') }} {{ $order->order_number }}</title>
    <style>
        @page { size: 80mm auto; margin: 4mm; }
        * { box-sizing: border-box; }
        body { width: 72mm; margin: 0 auto; font-family: 'Courier New', monospace; font-size: 11px; color: #000; padding: 4px; }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        hr { border: none; border-top: 1px dashed #000; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 1px 0; vertical-align: top; }
        .item-name { word-break: break-word; }
        .no-print { margin-top: 12px; display: flex; gap: 6px; justify-content: center; }
        .no-print button { padding: 6px 14px; font-family: sans-serif; cursor: pointer; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <div class="center">
        <div class="bold" style="font-size:13px">{{ config('pos.store_name') }}</div>
        <div>{{ config('pos.store_address') }}</div>
        @if (config('pos.store_phone'))<div>{{ __('Telp') }} {{ config('pos.store_phone') }}</div>@endif
    </div>
    <hr>
    <table>
        <tr><td>{{ __('No') }}</td><td class="right">{{ $order->order_number }}</td></tr>
        <tr><td>{{ __('Tanggal') }}</td><td class="right">{{ formatDate($order->transaction_time, 'd/m/Y H:i') }}</td></tr>
        <tr><td>{{ __('Kasir') }}</td><td class="right">{{ $order->kasir->name ?? '-' }}</td></tr>
        @if ($order->customer_name)<tr><td>{{ __('Pelanggan') }}</td><td class="right">{{ $order->customer_name }}</td></tr>@endif
    </table>
    <hr>
    <table>
        @foreach ($orderItems as $it)
            <tr><td colspan="2" class="item-name">{{ $it->product->name ?? __('[produk dihapus]') }}</td></tr>
            <tr>
                <td>&nbsp;&nbsp;{{ $it->quantity }} x {{ rupiah($it->quantity ? $it->total_price / $it->quantity : 0, false) }}</td>
                <td class="right">{{ rupiah($it->total_price, false) }}</td>
            </tr>
        @endforeach
    </table>
    <hr>
    <table>
        <tr><td>{{ __('Subtotal') }}</td><td class="right">{{ rupiah($order->subtotal, false) }}</td></tr>
        @if ($order->discount > 0)<tr><td>{{ __('Diskon') }}</td><td class="right">-{{ rupiah($order->discount, false) }}</td></tr>@endif
        @forelse ($order->taxes as $t)<tr><td>{{ $t->pivot->name }}</td><td class="right">{{ rupiah($t->pivot->amount, false) }}</td></tr>
        @empty @if ($order->tax > 0)<tr><td>{{ __('Pajak') }}</td><td class="right">{{ rupiah($order->tax, false) }}</td></tr>@endif
        @endforelse
        <tr class="bold"><td>{{ __('TOTAL') }}</td><td class="right">{{ rupiah($order->total_price, false) }}</td></tr>
        <tr><td>{{ __('Bayar') }} ({{ __($order->paymentLabel()) }})</td><td class="right">{{ rupiah($order->amount_paid, false) }}</td></tr>
        <tr><td>{{ __('Kembali') }}</td><td class="right">{{ rupiah($order->change_amount, false) }}</td></tr>
    </table>
    @if ($order->status !== App\Models\Order::STATUS_PAID)
        <hr><div class="center bold">*** {{ mb_strtoupper($order->statusLabel()) }} ***</div>
    @endif
    <hr>
    <div class="center">{{ config('pos.receipt_footer') }}</div>
    <div class="no-print">
        <button onclick="window.print()">{{ __('Cetak') }}</button>
        <button onclick="window.close()">{{ __('Tutup') }}</button>
    </div>
</body>
</html>
