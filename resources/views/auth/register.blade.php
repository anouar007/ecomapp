<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>{{ __('Create Account') }} - {{ setting('app_name', 'Solina Gallery') }}</title>
    <!-- Favicon -->
    <link rel="icon" href="{{ site_logo_url('favicon') }}" type="image/png">
    <link rel="icon" href="{{ site_logo_url('favicon') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ site_logo_url('favicon') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ site_logo_url('favicon') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ site_logo_url('apple_touch') }}">
    <link rel="shortcut icon" href="{{ site_logo_url('favicon') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Cairo:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ filemtime(public_path('css/auth.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/solina-auth.css') }}?v={{ filemtime(public_path('css/solina-auth.css')) }}">
    @if(app()->getLocale() === 'ar')
    <style>
        .form-check { padding-right: 1.5em; padding-left: 0; }
        .form-check .form-check-input { float: right; margin-right: -1.5em; margin-left: 0; }
    </style>
    @endif
</head>
<body class="solina-auth">
    <div class="auth-shell">
        <main class="auth-panel">
        <a href="{{ url('/') }}" class="auth-back"><i class="fas {{ app()->getLocale() === 'ar' ? 'fa-arrow-right' : 'fa-arrow-left' }}" aria-hidden="true"></i> {{ __('Retour à la boutique') }}</a>
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-logo">
                    <a href="{{ url('/') }}" title="{{ setting('app_name', 'Solina Gallery') }}">
                        @include('frontend.partials.logo', ['size' => 48])
                    </a>
                </div>
                <h1 class="auth-title">{{ __('Create Account') }}</h1>
                <p class="auth-subtitle">{{ __('Join') }} {{ setting('app_name', 'Solina Gallery') }} {{ __('and start shopping') }}</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}">
                @csrf

                <div class="form-group">
                    <label for="name" class="form-label">{{ __('Full Name') }}</label>
                    <input 
                        type="text" 
                        id="name" 
                        name="name" 
                        class="form-control @error('name') is-invalid @enderror" 
                        value="{{ old('name') }}" 
                        placeholder="{{ __('Enter your full name') }}"
                        required 
                        autofocus
                        autocomplete="name"
                    >
                    @error('name')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">{{ __('Email Address') }}</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        class="form-control @error('email') is-invalid @enderror" 
                        value="{{ old('email') }}" 
                        placeholder="{{ __('Enter your email') }}"
                        required
                        autocomplete="email"
                    >
                    @error('email')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">{{ __('Password') }}</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="form-control @error('password') is-invalid @enderror" 
                        placeholder="{{ __('Create a password') }}"
                        required
                        autocomplete="new-password"
                    >
                    <p class="password-requirements">{{ __('Password must be at least 8 characters') }}</p>
                    @error('password')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password_confirmation" class="form-label">{{ __('Confirm Password') }}</label>
                    <input 
                        type="password" 
                        id="password_confirmation" 
                        name="password_confirmation" 
                        class="form-control" 
                        placeholder="{{ __('Confirm your password') }}"
                        required
                        autocomplete="new-password"
                    >
                </div>

                <button type="submit" class="btn-primary">
                    {{ __('Create Account') }}
                </button>
            </form>

            <div class="auth-footer">
                <p>{{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Sign in') }}</a></p>
            </div>
        </div>
        </main>
        <aside class="auth-art" aria-hidden="true">
            <div class="auth-art-copy">
                <span class="auth-art-kicker">{{ setting('app_name', 'cameralik') }}</span>
                <p>{{ __('Rejoignez les créateurs.') }}</p>
            </div>
        </aside>
    </div>
</body>
</html>
