{{--
    <x-reports-filter :action="route('reports.sales')" :from="$from" :to="$to" :kasirList="$kasirs" showKasir />
    kasirList: koleksi/array model dengan id & name.
--}}
@props(['action', 'from' => null, 'to' => null, 'kasirList' => [], 'showKasir' => false])
<form method="GET" action="{{ $action }}" {{ $attributes->merge(['class' => 'card-clean mb-4']) }}>
    <div class="row g-3 align-items-end">
        <div class="col-sm-6 col-lg-3">
            <label class="form-label small" for="filter-from">{{ __('Dari tanggal') }}</label>
            <input type="date" id="filter-from" name="from" value="{{ request('from', $from) }}" class="form-control">
        </div>
        <div class="col-sm-6 col-lg-3">
            <label class="form-label small" for="filter-to">{{ __('Sampai tanggal') }}</label>
            <input type="date" id="filter-to" name="to" value="{{ request('to', $to) }}" class="form-control">
        </div>
        @if ($showKasir)
            <div class="col-sm-6 col-lg-3">
                <label class="form-label small" for="filter-kasir">{{ __('Kasir') }}</label>
                <select id="filter-kasir" name="kasir_id" class="form-select">
                    <option value="">{{ __('Semua kasir') }}</option>
                    @foreach ($kasirList as $kasir)
                        <option value="{{ data_get($kasir, 'id') }}" @selected((string) request('kasir_id') === (string) data_get($kasir, 'id'))>{{ data_get($kasir, 'name') }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-sm-6 col-lg-3 d-flex gap-2">
            <x-button icon="filter" class="flex-grow-1">{{ __('Terapkan') }}</x-button>
            <x-button :href="$action" variant="ghost" title="{{ __('Reset filter') }}" icon="undo"></x-button>
        </div>
    </div>
</form>
