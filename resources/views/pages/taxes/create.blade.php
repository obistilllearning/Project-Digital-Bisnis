@extends('layouts.app')

@section('title', __('Tambah Pajak'))

@section('main')
<section class="section">
    <x-page-header :title="__('Tambah Pajak')"
        :breadcrumbs="[['label' => __('Pajak'), 'url' => route('tax.index')], ['label' => __('Tambah')]]" />
    @include('pages.taxes._form')
</section>
@endsection
