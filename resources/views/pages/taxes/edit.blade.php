@extends('layouts.app')

@section('title', __('Edit Pajak'))

@section('main')
<section class="section">
    <x-page-header :title="__('Edit Pajak')" :subtitle="$tax->name"
        :breadcrumbs="[['label' => __('Pajak'), 'url' => route('tax.index')], ['label' => __('Edit')]]" />
    @include('pages.taxes._form')
</section>
@endsection
