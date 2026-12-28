{{--
    Kerangka bersama halaman laporan.
    Variabel: $type, $title, $from, $to, $kasirList, $categories
    Opsi:     $filterOpts = ['kasir' => bool, 'category' => bool, 'payment' => bool, 'dates' => bool]
--}}
@php
    $filterOpts = array_merge(['kasir' => false, 'category' => false, 'payment' => false, 'dates' => true], $filterOpts ?? []);
@endphp
<x-page-header :title="__($title)"
    :subtitle="$filterOpts['dates'] ? formatDate($from, 'd M Y').' – '.formatDate($to, 'd M Y') : __('Kondisi stok saat ini')"
    :breadcrumbs="[['label' => __('Laporan'), 'url' => route('reports.index')], ['label' => __($title)]]" />

@if ($filterOpts['dates'])
    <x-reports-filter-bar :action="route('reports.'.$type)" :from="$from->toDateString()" :to="$to->toDateString()"
        :kasirList="$kasirList" :categories="$categories"
        :showKasir="$filterOpts['kasir']" :showCategory="$filterOpts['category']" :showPayment="$filterOpts['payment']"
        :payments="config('pos.payment_methods')" />
@endif
