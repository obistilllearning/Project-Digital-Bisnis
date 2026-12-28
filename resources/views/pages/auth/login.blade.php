@extends('layouts.auth')

@section('title', __('Masuk'))

@section('main')
<div class="d-flex" style="min-height:100vh">
    <div class="col-12 col-lg-6 d-flex align-items-center justify-content-center p-4 p-md-5 bg-white">
        <div class="auth-card">
            <div class="text-center mb-4">
                <img src="{{ asset('img/kasivo-logo.png') }}" alt="{{ config('app.name') }}" class="auth-logo mb-3">
                <h2 class="h3 fw-bold">{{ config('app.name') }}</h2>
                <p class="text-muted">{{ __('Masuk untuk melanjutkan ke panel admin') }}</p>
            </div>

            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="email">{{ __('Email') }}</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}"
                           class="form-control @error('email') is-invalid @enderror"
                           autofocus required>
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between">
                        <label class="form-label" for="password">{{ __('Password') }}</label>
                        <a href="{{ route('password.request') }}" class="small">{{ __('Lupa password?') }}</a>
                    </div>
                    <div class="input-group">
                        <input type="password" name="password" id="password"
                               class="form-control @error('password') is-invalid @enderror" required>
                        <button type="button" class="btn btn-outline-secondary" data-toggle-pwd="password" aria-label="{{ __('Lihat password') }}">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label" for="remember">{{ __('Ingat saya') }}</label>
                </div>
                <button type="submit" class="btn btn-primary w-100 btn-lg">{{ __('Masuk') }}</button>
            </form>
            <p class="text-center mt-4 mb-0">{{ __('Cafe Anda belum terdaftar?') }} <a href="{{ route('register') }}" class="fw-semibold">{{ __('Daftar sekarang') }}</a></p>
        </div>
    </div>
    <div class="col-lg-6 d-none d-lg-flex align-items-center justify-content-center text-white p-5 auth-hero">
        <div class="text-center" style="max-width:420px">
            <i class="fas fa-store fa-4x mb-4 opacity-75"></i>
            <h3 class="fw-bold">{{ __('Kelola Bisnis Anda dengan Mudah') }}</h3>
            <p class="opacity-75">{{ __('Dashboard, produk, transaksi, dan laporan POS — semua dalam satu tempat.') }}</p>
        </div>
    </div>
</div>
@endsection
