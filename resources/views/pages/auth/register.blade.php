@extends('layouts.auth')

@section('title', __('Daftarkan Cafe'))

@section('main')
@php $selectedPlan = old('plan', request('plan', 'pro')); @endphp
<div class="d-flex justify-content-center p-3 p-md-5" style="min-height:100vh">
    <div class="w-100" style="max-width:760px">
        <div class="mb-4">
            <a href="{{ url('/') }}" class="d-inline-flex align-items-center gap-2 text-decoration-none text-body fw-bold mb-3"><img src="{{ asset('img/logo.svg') }}" alt="" style="height:32px">{{ config('app.name') }}</a>
            <h1 class="h3 fw-bold mb-1">{{ __('Daftarkan cafe Anda') }}</h1>
            <p class="text-muted mb-0">{{ __('Paket berbayar bisa dicoba gratis :days hari, tanpa pembayaran di awal.', ['days' => App\Models\Tenant::TRIAL_DAYS]) }}</p>
        </div>

        <form method="POST" action="{{ route('register') }}">
            @csrf
            <x-card :title="__('Data cafe')">
                <div class="row">
                    <div class="col-md-6"><x-form-input name="store_name" :label="__('Nama cafe')" required maxlength="100" autofocus /></div>
                    <div class="col-md-6"><x-form-input name="phone" type="tel" :label="__('Nomor telepon')" required maxlength="30" /></div>
                </div>
                <x-form-input name="address" :label="__('Alamat')" maxlength="255" :help="__('Ditampilkan di struk. Bisa diisi nanti.')" />
            </x-card>

            <x-card :title="__('Paket')">
                <div class="row g-3">
                    @foreach ($plans as $plan)
                        <div class="col-md-4">
                            <input type="radio" class="btn-check" name="plan" id="plan-{{ $plan->slug }}" value="{{ $plan->slug }}" @checked($selectedPlan === $plan->slug) required>
                            <label class="plan-option" for="plan-{{ $plan->slug }}">
                                <span class="fw-bold d-block">{{ $plan->name }}</span>
                                <span class="d-block mb-2">{{ $plan->isFree() ? 'Rp 0' : rupiah($plan->price).'/'.__('bulan') }}</span>
                                <x-plan-features :plan="$plan" />
                            </label>
                        </div>
                    @endforeach
                </div>
                @error('plan')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
            </x-card>

            <x-card :title="__('Akun pemilik')">
                <div class="row">
                    <div class="col-md-6"><x-form-input name="name" :label="__('Nama lengkap')" required maxlength="100" autocomplete="name" /></div>
                    <div class="col-md-6"><x-form-input name="email" type="email" :label="__('Email')" required autocomplete="email" /></div>
                    <div class="col-md-6"><x-form-input name="password" type="password" :label="__('Password')" required minlength="8" autocomplete="new-password" :help="__('Minimal 8 karakter')" /></div>
                    <div class="col-md-6"><x-form-input name="password_confirmation" type="password" :label="__('Ulangi password')" required minlength="8" autocomplete="new-password" /></div>
                </div>
            </x-card>

            <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('Daftarkan Cafe') }}</button>
        </form>
        <p class="text-center mt-4">{{ __('Sudah punya akun?') }} <a href="{{ route('login') }}">{{ __('Masuk') }}</a></p>
    </div>
</div>
@endsection
