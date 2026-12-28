@extends('layouts.app')

@section('title', __('Tambah Kategori'))

@section('main')
<section class="section">
    <x-page-header :title="__('Tambah Kategori')"
        :breadcrumbs="[['label' => __('Kategori'), 'url' => route('categories.index')], ['label' => __('Tambah')]]" />
    @include('pages.categories._form')
</section>
@endsection
