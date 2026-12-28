{{-- Template PDF & cetak untuk semua laporan. Data dari SalesReport::table(). --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }} — {{ config('pos.store_name') }}</title>
    <style>
        @page { size: A4 landscape; margin: 14mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1F2937; margin: 0; }
        .head { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .brand { font-size: 16px; font-weight: bold; color: #1D4ED8; }
        .muted { color: #6B7280; }
        .right { text-align: right; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #EFF6FF; color: #1D4ED8; text-transform: uppercase; font-size: 9px; padding: 6px; text-align: left; }
        table.data td { padding: 5px 6px; border-bottom: 1px solid #E5E7EB; }
        table.data tr.total td { font-weight: bold; border-top: 2px solid #1F2937; }
        .num { text-align: right; white-space: nowrap; }
        .foot { margin-top: 16px; font-size: 9px; }
        .actions { margin: 12px 0; }
        @media print { .actions { display: none; } }
    </style>
</head>
<body @if ($autoPrint ?? false) onload="window.print()" @endif>
    @if ($autoPrint ?? false)
        <div class="actions"><button onclick="window.print()">{{ __('Cetak') }}</button> <button onclick="window.close()">{{ __('Tutup') }}</button></div>
    @endif
    <table class="head">
        <tr>
            <td>
                <div class="brand">{{ config('pos.store_name') }}</div>
                <div style="font-size:14px;font-weight:bold;margin-top:4px">{{ __('Laporan') }} {{ $title }}</div>
            </td>
            <td class="right muted">
                @if ($type === 'inventory')
                    {{ __('Per') }} {{ formatDate(now(), 'd F Y H:i') }}
                @else
                    {{ __('Periode') }}: {{ formatDate($from, 'd M Y') }} – {{ formatDate($to, 'd M Y') }}
                @endif
            </td>
        </tr>
    </table>

    <table class="data">
        <thead><tr>@foreach ($headings as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($rows as $row)
                <tr class="{{ ($row[0] ?? '') === 'TOTAL' ? 'total' : '' }}">
                    @foreach (array_values($row) as $i => $cell)
                        <td class="{{ is_numeric($cell) ? 'num' : '' }}">
                            {{ in_array($i, $money, true) && is_numeric($cell) ? rupiah($cell) : (is_numeric($cell) && ! is_float($cell) ? number_format($cell, 0, ',', '.') : $cell) }}
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($headings) }}" class="muted">{{ __('Tidak ada data.') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="foot muted">{{ __('Dicetak pada :date oleh :name.', ['date' => formatDate(now()), 'name' => auth()->user()->name]) }}</div>
</body>
</html>
