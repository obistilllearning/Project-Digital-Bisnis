<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Akses Ditolak') }} — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.png') }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap">
    @include('layouts.partials.vendor-css')
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="bg-light">
<div class="d-flex align-items-center justify-content-center p-4" style="min-height:100vh">
    <div class="card-clean text-center" style="max-width:440px">
        <div class="empty-state-icon mx-auto mb-3 bg-danger-100 text-danger-600">
            <i class="fas fa-lock fa-2x"></i>
        </div>
        <h1 class="h4 fw-bold mb-2">{{ __('Akses Ditolak') }}</h1>
        <p class="text-muted mb-4">
            {{ $exception->getMessage() ? __($exception->getMessage()) : __('Anda tidak memiliki akses ke halaman ini.') }}
        </p>
        <a href="{{ url('/home') }}" class="btn btn-primary"><i class="fas fa-home me-1"></i>{{ __('Kembali ke Dashboard') }}</a>
    </div>
</div>
</body>
</html>
