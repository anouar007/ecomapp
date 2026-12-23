<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>{{ __('Sign In') }} - {{ setting('app_name', 'Solina Gallery') }}</title>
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
                <h1 class="auth-title">{{ __('Welcome Back') }}</h1>
                <p class="auth-subtitle">{{ __('Sign in to your account to continue') }}</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf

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
                        autofocus
                        autocomplete="email"
                    >
                    @error('email')
                        @if($message !== $errors->first())<span class="invalid-feedback">{{ $message }}</span>@endif
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">{{ __('Password') }}</label>
                    <div class="password-wrap">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-control @error('password') is-invalid @enderror" 
                            placeholder="{{ __('Enter your password') }}"
                            required
                            autocomplete="current-password"
                        >
                        <button type="button" class="password-toggle" id="togglePassword" aria-label="{{ __('Afficher le mot de passe') }}" aria-pressed="false"><i class="fas fa-eye" aria-hidden="true"></i></button>
                    </div>
                    @error('password')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-check">
                    <input type="checkbox" id="remember" name="remember" class="form-check-input">
                    <label for="remember" class="form-check-label">{{ __('Remember me') }}</label>
                </div>

                <button type="submit" class="btn-primary">
                    {{ __('Sign In') }}
                </button>
            </form>

            <div class="auth-footer">
                <p>{{ __("Don't have an account?") }} <a href="{{ route('register') }}">{{ __('Create one') }}</a></p>
            </div>
        </div>
        </main>
        <aside class="auth-art" aria-hidden="true" style="background-image: url('{{ asset('images/solina/hero-editorial.jpg') }}')">
            <div class="auth-art-copy">
                <span class="auth-art-kicker">{{ setting('app_name', 'Solina Gallery') }}</span>
                <p>{{ __('Bon retour.') }}</p>
                <small>{{ __('Verre gravé, laiton doré & métal argenté') }}</small>
            </div>
        </aside>
    </div>
    <script>
        (function () {
            var b = document.getElementById('togglePassword'), i = document.getElementById('password');
            if (!b || !i) return;
            b.addEventListener('click', function () {
                var show = i.type === 'password';
                i.type = show ? 'text' : 'password';
                b.setAttribute('aria-pressed', show ? 'true' : 'false');
                b.firstElementChild.className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
            });
        })();
    </script>
</body>
</html>
