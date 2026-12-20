@extends('layouts.frontend')

@section('content')
@php
    $accountUser = auth()->user();
    $firstName = \Illuminate\Support\Str::before(trim($accountUser->name), ' ') ?: $accountUser->name;
    $accountTabs = [
        ['route' => 'customer.dashboard', 'match' => 'customer.dashboard', 'icon' => 'fa-house', 'label' => __('Dashboard')],
        ['route' => 'customer.orders', 'match' => 'customer.orders*', 'icon' => 'fa-bag-shopping', 'label' => __('My Orders')],
        ['route' => 'customer.profile', 'match' => 'customer.profile', 'icon' => 'fa-user', 'label' => __('Profile Settings')],
    ];
@endphp
<div class="clk-account">
    <div class="clk-wrap">
        <header class="clk-page-head" style="padding-bottom: 24px;">
            <div class="clk-page-head-row">
                <div class="d-flex align-items-center gap-3">
                    <span class="clk-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($accountUser->name, 0, 1)) }}</span>
                    <div>
                        <h1 class="clk-h1" style="font-size: clamp(30px, 3.6vw, 46px); margin: 0;">{{ __('Bonjour') }}, {{ $firstName }}</h1>
                        <p class="clk-help mb-0 mt-1">{{ $accountUser->email }}</p>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="clk-btn secondary sm">
                        <i class="fas fa-arrow-right-from-bracket" aria-hidden="true"></i>
                        <span>{{ __('Logout') }}</span>
                    </button>
                </form>
            </div>
        </header>

        <nav class="clk-tabs" aria-label="{{ __('Mon compte') }}">
            @foreach($accountTabs as $tab)
                @php $isActive = request()->routeIs($tab['match']); @endphp
                <a href="{{ route($tab['route']) }}" class="clk-tab {{ $isActive ? 'active' : '' }}" @if($isActive) aria-current="page" @endif>
                    <i class="fas {{ $tab['icon'] }}" aria-hidden="true"></i>
                    <span>{{ $tab['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="clk-account-body">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show mb-4" role="status">
                    <i class="fas fa-circle-check me-2" aria-hidden="true"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Close') }}"></button>
                </div>
            @endif

            @yield('dashboard_content')
        </div>
    </div>
</div>
@endsection
