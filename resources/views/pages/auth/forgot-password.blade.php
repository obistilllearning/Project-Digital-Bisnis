@extends('layouts.auth')

@section('title', __('Lupa Password'))

@section('main')
<div class="d-flex align-items-center justify-content-center p-4" style="min-height:100vh">
    <div class="card auth-card">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <img src="{{ asset('img/logo.svg') }}" alt="" style="height:44px" class="mb-3">
                <h2 class="h4 fw-bold">{{ __('Lupa Password') }}</h2>
                <p class="text-muted small">{{ __('Masukkan email akun Anda. Kami akan mengirim link untuk membuat password baru.') }}</p>
            </div>

            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="email">{{ __('Email') }}</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}"
                           class="form-control @error('email') is-invalid @enderror" autofocus required>
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <button type="submit" class="btn btn-primary w-100">{{ __('Kirim Link Reset') }}</button>
            </form>

            <p class="text-center mt-4 mb-0 small">
                <a href="{{ route('login') }}"><i class="fas fa-arrow-left me-1"></i>{{ __('Kembali ke halaman masuk') }}</a>
            </p>
        </div>
    </div>
</div>
@endsection
