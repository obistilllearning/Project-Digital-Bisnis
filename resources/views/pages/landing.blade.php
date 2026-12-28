@extends('layouts.auth')

@section('title', __('Kasir online untuk cafe'))

@section('main')
<header class="bg-white border-bottom">
    <div class="container d-flex align-items-center justify-content-between py-3">
        <span class="d-flex align-items-center gap-2 fw-bold fs-5"><img src="{{ asset('img/logo.svg') }}" alt="" style="height:32px">{{ config('app.name') }}</span>
        <nav class="d-flex gap-2">
            <a href="{{ route('login') }}" class="btn btn-light">{{ __('Masuk') }}</a>
            <a href="{{ route('register') }}" class="btn btn-primary">{{ __('Daftarkan Cafe') }}</a>
        </nav>
    </div>
</header>

<main>
    <section class="container py-5">
        <div class="row align-items-center py-lg-5">
            <div class="col-lg-8">
                <h1 class="display-5 fw-bold mb-3">{{ __('Kasir, stok, dan laporan cafe dalam satu aplikasi') }}</h1>
                <p class="lead text-muted mb-4">{{ __('Kasir bertransaksi lewat aplikasi Android, pemilik memantau penjualan lewat web. Daftar sekali, langsung bisa dipakai.') }}</p>
                <a href="{{ route('register') }}" class="btn btn-primary btn-lg">{{ __('Coba gratis :days hari', ['days' => App\Models\Tenant::TRIAL_DAYS]) }}</a>
            </div>
        </div>
    </section>

    <section class="bg-white border-top py-5">
        <div class="container">
            <h2 class="h3 fw-bold mb-4">{{ __('Pilih paket') }}</h2>
            <div class="row g-3">
                @foreach ($plans as $plan)
                    <div class="col-md-4">
                        <div class="card-clean h-100 d-flex flex-column">
                            <h3 class="h5 fw-bold mb-1">{{ $plan->name }}</h3>
                            <p class="text-muted small">{{ $plan->description }}</p>
                            <p class="mb-3"><span class="h3 fw-bold">{{ $plan->isFree() ? __('Gratis') : rupiah($plan->price) }}</span>
                                @unless ($plan->isFree())<span class="text-muted">/{{ __('bulan') }}</span>@endunless</p>
                            <x-plan-features :plan="$plan" class="mb-4" />
                            <a href="{{ route('register', ['plan' => $plan->slug]) }}" class="btn btn-outline-primary mt-auto">{{ __('Pilih :plan', ['plan' => $plan->name]) }}</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</main>
@endsection
