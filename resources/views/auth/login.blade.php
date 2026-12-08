@extends('layouts.auth')

@section('title', 'Login | ZeroRiskInitiative')

@section('head')
<link rel="preload" as="image" href="{{ Vite::asset('resources/images/auth-background.webp') }}" type="image/webp" fetchpriority="high">
@endsection

@section('content')
<main id="main-content" tabindex="-1" class="page auth-background login-experience" data-login-experience data-login-instant="{{ $errors->any() || session('success') || old('email') ? 'true' : 'false' }}">
    <div class="auth-container">
        <section class="brand-panel">
            <div class="brand-badge">ZERO RISK SYSTEM</div>

            <h1>
                ZeroRisk<span>Initiative</span>
            </h1>

            <p>
                Sign in to your learning workspace.
            </p>

            @include('auth.partials.construction-worker')
        </section>

        <section class="form-panel">
            <h2>Welcome Back</h2>
            <p class="subtitle">Sign in to continue.</p>

            @if (session('success'))
                <div class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('login.submit') }}" method="POST">
                @csrf

                <div class="form-group">
                    <label for="email">Email address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="Enter your email" autocomplete="email"
                        required
                    >
                <x-field-error name="email" />
                </div>

                <div class="form-group">
                    <label for="password">Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password" autocomplete="current-password"
                        required
                    >
                <x-field-error name="password" />
                </div>

                <button type="submit" class="button">
                    Sign In
                </button>
            </form>

            <p class="form-link"><a href="{{ route('password.request') }}">Forgot your password?</a></p>

            <p class="form-link">
                First time here?
                <a href="{{ route('new-user') }}">New User</a>
            </p>
        </section>
    </div>
</main>
@endsection
