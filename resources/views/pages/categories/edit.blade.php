@extends('layouts.app')

@section('title', __('Edit Kategori'))

@section('main')
<section class="section">
    <x-page-header :title="__('Edit Kategori')" :subtitle="$category->name"
        :breadcrumbs="[['label' => __('Kategori'), 'url' => route('categories.index')], ['label' => __('Edit')]]" />
    @include('pages.categories._form')
</section>
@endsection
