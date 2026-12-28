@extends('layouts.auth')

@section('title', __('Akses cafe ditutup'))

@section('main')
<div class="d-flex align-items-center justify-content-center p-4" style="min-height:100vh">
    <div class="card-clean text-center" style="max-width:440px">
        <div class="empty-state-icon mx-auto mb-3 bg-danger-100 text-danger-600"><i class="fas fa-store-slash fa-2x"></i></div>
        <h1 class="h4 fw-bold mb-2">{{ __('Akses cafe ditutup') }}</h1>
        <p class="text-muted mb-4">{{ $message }}</p>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-primary">{{ __('Keluar') }}</button></form>
    </div>
</div>
@endsection
