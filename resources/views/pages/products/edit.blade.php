@extends('layouts.app')

@section('title', __('Edit Produk'))

@section('main')
<section class="section">
    <x-page-header :title="__('Edit Produk')" :subtitle="$product->name"
        :breadcrumbs="[['label' => __('Produk'), 'url' => route('product.index')], ['label' => __('Edit')]]" />
    @include('pages.products._form')
</section>
@endsection
