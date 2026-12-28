@extends('layouts.auth')

@section('title', __('Reset Password'))

@section('main')
<div class="d-flex align-items-center justify-content-center p-4" style="min-height:100vh">
    <div class="card auth-card">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <img src="{{ asset('img/logo.svg') }}" alt="" style="height:44px" class="mb-3">
                <h2 class="h4 fw-bold">{{ __('Buat Password Baru') }}</h2>
            </div>

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $request->route('token') }}">
                <div class="mb-3">
                    <label class="form-label" for="email">{{ __('Email') }}</label>
                    <input type="email" name="email" id="email" value="{{ old('email', $request->email) }}"
                           class="form-control @error('email') is-invalid @enderror" required>
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">{{ __('Password baru') }}</label>
                    <div class="input-group">
                        <input type="password" name="password" id="password"
                               class="form-control @error('password') is-invalid @enderror" required autofocus>
                        <button type="button" class="btn btn-outline-secondary" data-toggle-pwd="password"><i class="fas fa-eye"></i></button>
                    </div>
                    @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password_confirmation">{{ __('Ulangi password') }}</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">{{ __('Simpan Password') }}</button>
            </form>
        </div>
    </div>
</div>
@endsection
