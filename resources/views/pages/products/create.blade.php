@extends('layouts.app')

@section('title', __('Tambah Produk'))

@section('main')
<section class="section">
    <x-page-header :title="__('Tambah Produk')"
        :breadcrumbs="[['label' => __('Produk'), 'url' => route('product.index')], ['label' => __('Tambah')]]" />
    @include('pages.products._form')
</section>
@endsection
