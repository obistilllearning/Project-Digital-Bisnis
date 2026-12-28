@extends('layouts.app')

@section('title', __('Edit Pengguna'))

@section('main')
<section class="section">
    <x-page-header :title="__('Edit Pengguna')" :subtitle="$user->name"
        :breadcrumbs="[['label' => __('Pengguna'), 'url' => auth()->user()->can('viewAny', App\Models\User::class) ? route('user.index') : null], ['label' => __('Edit')]]" />
    @include('pages.users._form')
</section>
@endsection
