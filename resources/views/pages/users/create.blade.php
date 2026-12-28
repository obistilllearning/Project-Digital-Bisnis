@extends('layouts.app')

@section('title', __('Tambah Pengguna'))

@section('main')
<section class="section">
    <x-page-header :title="__('Tambah Pengguna')"
        :breadcrumbs="[['label' => __('Pengguna'), 'url' => route('user.index')], ['label' => __('Tambah')]]" />
    @include('pages.users._form')
</section>
@endsection
