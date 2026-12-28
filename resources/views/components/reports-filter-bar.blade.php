{{--
    Versi lengkap filter laporan.
    <x-reports-filter-bar :action="route('reports.sales')" :from="$from" :to="$to"
        :kasirList="$kasirs" :categories="$categories->pluck('name','id')"
        :exportFormats="['xlsx','csv','pdf','print']" showKasir showCategory showPayment showStatus />
    Tombol export menambahkan ?export=<format> ke query filter yang sedang aktif.
--}}
@props([
    'action', 'from' => null, 'to' => null,
    'kasirList' => [], 'categories' => [],
    'payments' => ['cash' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'],
    'statuses' => ['paid' => 'Lunas', 'pending' => 'Menunggu', 'cancelled' => 'Dibatalkan', 'refunded' => 'Refund'],
    'showKasir' => false, 'showCategory' => false, 'showPayment' => false, 'showStatus' => false,
    'exportFormats' => ['xlsx', 'csv', 'pdf', 'print'],
])
@php
    $today = now()->toDateString();
    $presets = [
        'today' => [__('Hari Ini'), $today, $today],
        'week' => [__('Minggu Ini'), now()->startOfWeek()->toDateString(), $today],
        'month' => [__('Bulan Ini'), now()->startOfMonth()->toDateString(), $today],
    ];
    $curFrom = request('from', $from);
    $curTo = request('to', $to);
    $activePreset = collect($presets)->search(fn ($p) => $p[1] === $curFrom && $p[2] === $curTo) ?: 'custom';
    $exportIcons = ['xlsx' => 'file-excel', 'csv' => 'file-csv', 'pdf' => 'file-pdf', 'print' => 'print'];
    $exportLabels = ['xlsx' => 'Excel', 'csv' => 'CSV', 'pdf' => 'PDF', 'print' => __('Cetak')];
@endphp
<form method="GET" action="{{ $action }}" {{ $attributes->merge(['class' => 'card-clean mb-4']) }}>
    <div class="d-flex flex-wrap gap-2 mb-3">
        @foreach ($presets as $key => [$presetLabel, $pFrom, $pTo])
            <a href="{{ $action }}?{{ http_build_query(array_merge(request()->except(['from', 'to', 'page', 'export']), ['from' => $pFrom, 'to' => $pTo])) }}"
               class="btn btn-sm rounded-pill {{ $activePreset === $key ? 'btn-primary' : 'btn-light' }}">{{ $presetLabel }}</a>
        @endforeach
        <span class="btn btn-sm rounded-pill {{ $activePreset === 'custom' ? 'btn-primary' : 'btn-light' }} pe-none">{{ __('Custom') }}</span>
    </div>

    <div class="row g-3 align-items-end">
        <div class="col-sm-6 col-lg-2">
            <label class="form-label small" for="bar-from">{{ __('Dari') }}</label>
            <input type="date" id="bar-from" name="from" value="{{ $curFrom }}" class="form-control">
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label small" for="bar-to">{{ __('Sampai') }}</label>
            <input type="date" id="bar-to" name="to" value="{{ $curTo }}" class="form-control">
        </div>
        @if ($showKasir)
            <div class="col-sm-6 col-lg-2">
                <label class="form-label small" for="bar-kasir">{{ __('Kasir') }}</label>
                <select id="bar-kasir" name="kasir_id" class="form-select">
                    <option value="">{{ __('Semua') }}</option>
                    @foreach ($kasirList as $kasir)
                        <option value="{{ data_get($kasir, 'id') }}" @selected((string) request('kasir_id') === (string) data_get($kasir, 'id'))>{{ data_get($kasir, 'name') }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        @if ($showCategory)
            <div class="col-sm-6 col-lg-2">
                <label class="form-label small" for="bar-category">{{ __('Kategori') }}</label>
                <select id="bar-category" name="category_id" class="form-select">
                    <option value="">{{ __('Semua') }}</option>
                    @foreach ($categories as $id => $categoryName)
                        <option value="{{ $id }}" @selected((string) request('category_id') === (string) $id)>{{ $categoryName }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        @if ($showPayment)
            <div class="col-sm-6 col-lg-2">
                <label class="form-label small" for="bar-payment">{{ __('Pembayaran') }}</label>
                <select id="bar-payment" name="payment_method" class="form-select">
                    <option value="">{{ __('Semua') }}</option>
                    @foreach ($payments as $key => $paymentLabel)
                        <option value="{{ $key }}" @selected(request('payment_method') === $key)>{{ __($paymentLabel) }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        @if ($showStatus)
            <div class="col-sm-6 col-lg-2">
                <label class="form-label small" for="bar-status">{{ __('Status') }}</label>
                <select id="bar-status" name="status" class="form-select">
                    <option value="">{{ __('Semua') }}</option>
                    @foreach ($statuses as $key => $statusLabel)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ __($statusLabel) }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-sm-6 col-lg-2 d-flex gap-2">
            <x-button icon="filter" class="flex-grow-1">{{ __('Terapkan') }}</x-button>
            <x-button :href="$action" variant="ghost" title="{{ __('Reset filter') }}" icon="undo"></x-button>
        </div>
    </div>

    @if (count($exportFormats) && ! auth()->user()->can('export-reports'))
        <div class="border-top pt-3 mt-3 text-end small text-muted"><i class="fas fa-lock me-1"></i>{{ __('Export laporan tersedia di paket Basic dan Pro.') }}
            @can('manage-subscription')<a href="{{ route('subscription.index') }}">{{ __('Upgrade paket') }}</a>@endcan
        </div>
    @elseif (count($exportFormats))
        <div class="d-flex flex-wrap gap-2 justify-content-end border-top pt-3 mt-3">
            @foreach ($exportFormats as $format)
                <a href="{{ $action }}?{{ http_build_query(array_merge(request()->except(['page', 'export']), ['export' => $format])) }}"
                   class="btn btn-sm btn-outline-secondary" @if ($format === 'print') target="_blank" @endif>
                    <i class="fas fa-{{ $exportIcons[$format] ?? 'download' }} me-1"></i>{{ $exportLabels[$format] ?? strtoupper($format) }}
                </a>
            @endforeach
        </div>
    @endif
</form>
