<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('Dashboard')) — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.png') }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    @include('layouts.partials.vendor-css')
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/components.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/custom.css') }}">
    @stack('style')
</head>
<body>
<div id="app">
    <div class="main-wrapper main-wrapper-1">
        @include('components.header')
        @include('components.sidebar')
        <div class="sidebar-overlay"></div>
        <div class="main-content">
            @include('layouts.partials.subscription-banner')
            @yield('main')
        </div>
        @include('components.footer')
    </div>
</div>
@include('layouts.partials.vendor-js')
<script src="{{ asset('js/stisla.js') }}"></script>
<script src="{{ asset('js/scripts.js') }}"></script>
<script src="{{ asset('js/custom.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>
@include('layouts.alert')
@stack('scripts')
</body>
</html>
