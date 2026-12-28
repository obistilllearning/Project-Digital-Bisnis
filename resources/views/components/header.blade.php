@php
    $authUser = auth()->user();
    $initials = initials($authUser->name);
@endphp
<div class="navbar-bg"></div>
<nav class="main-navbar">
    <div class="d-flex align-items-center gap-2">
        <a href="#" data-toggle="sidebar" class="nav-link" aria-label="{{ __('Buka menu') }}">
            <i class="fas fa-bars"></i>
        </a>
        <h1 class="navbar-title">@yield('title', __('Dashboard'))</h1>
    </div>

    <div class="d-flex align-items-center gap-1">
        <a href="#" class="nav-link" data-theme-toggle title="{{ __('Ganti tema') }}">
            <i class="fas fa-moon"></i>
        </a>

        <div class="dropdown">
            <a href="#" class="nav-link d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
                @if ($authUser->avatar_url)
                    <img src="{{ $authUser->avatar_url }}" alt="" class="user-avatar">
                @else
                    <span class="user-avatar">{{ $initials }}</span>
                @endif
                <span class="d-none d-md-inline fw-semibold">{{ $authUser->name }}</span>
                <i class="fas fa-chevron-down small"></i>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="px-3 py-2 small text-muted">{{ $authUser->email }}</li>
                <li><hr class="dropdown-divider"></li>
                @unless ($authUser->is_super_admin)
                <li><a class="dropdown-item" href="{{ route('profile.show') }}"><i class="fas fa-user"></i>{{ __('Profil Saya') }}</a></li>
                @endunless
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger"><i class="fas fa-sign-out-alt"></i>{{ __('Keluar') }}</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</nav>
