@extends('layouts.auth')

@section('title', __('Sign in'))
@section('heading', __('Welcome back'))
@section('subheading', __('Sign in to your 3DY account'))

@section('content')
<form
    method="POST"
    action="{{ route('login') }}"
    x-data="{ isSubmitting: false }"
    x-on:submit="isSubmitting = true"
    novalidate
>
    @csrf

    <div class="field" style="--i:1">
        <label class="t" for="email">{{ __('Email') }}</label>
        <div class="box{{ $errors->has('email') ? ' bad' : '' }}">
            <span class="box-ring" aria-hidden="true"></span>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                placeholder="name@company.com"
                required
                inputmode="email"
                autocomplete="username"
                autocapitalize="none"
                spellcheck="false"
                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                aria-describedby="email-error"
            >
        </div>
        <div id="email-error" aria-live="polite">
            <x-input-error :messages="$errors->get('email')" class="msg" />
        </div>
    </div>

    <div x-data="{ showPassword: false, capsLock: false }" class="field" style="--i:2">
        <label class="t" for="password">{{ __('Password') }}</label>
        <div class="box{{ $errors->has('password') ? ' bad' : '' }}">
            <span class="box-ring" aria-hidden="true"></span>
            <input
                id="password"
                type="password"
                :type="showPassword ? 'text' : 'password'"
                name="password"
                required
                autocomplete="current-password"
                autocapitalize="none"
                spellcheck="false"
                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                aria-describedby="password-error caps-lock-warning"
                x-on:keyup="capsLock = $event.getModifierState('CapsLock')"
                x-on:keydown="capsLock = $event.getModifierState('CapsLock')"
            >
            <button
                type="button"
                x-on:click="showPassword = !showPassword"
                aria-label="{{ __('Show password') }}"
                :aria-label="showPassword ? '{{ __('Hide password') }}' : '{{ __('Show password') }}'"
                :aria-pressed="showPassword"
                aria-controls="password"
                class="eye"
            >
                <svg x-show="!showPassword" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg x-show="showPassword" x-cloak viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A9.7 9.7 0 0112 5c6.4 0 10 7 10 7a17 17 0 01-3.2 4M6.5 6.7C3.7 8.5 2 12 2 12s3.6 7 10 7c1.7 0 3.2-.4 4.5-1M9.9 9.9a3 3 0 004.2 4.2"/></svg>
            </button>
        </div>
        <p id="caps-lock-warning" x-show="capsLock" x-cloak role="alert" class="caps">{{ __('Caps Lock is on') }}</p>
        <div id="password-error" aria-live="polite">
            <x-input-error :messages="$errors->get('password')" class="msg" />
        </div>
    </div>

    <div class="row" style="--i:3">
        <label class="chk" for="remember">
            <input id="remember" type="checkbox" name="remember" value="1" @checked(old('remember'))>
            <span class="cb" aria-hidden="true"><svg viewBox="0 0 12 12"><path d="M2 6.5l2.6 2.6L10 3.5"/></svg></span>{{ __('Remember me') }}
        </label>
        @if (Route::has('password.request'))
            <a class="login-link" href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>
        @endif
    </div>

    <button
        type="submit"
        class="btn"
        aria-label="{{ __('Sign in') }}"
        style="--i:4"
        x-bind:disabled="isSubmitting"
        x-bind:aria-busy="isSubmitting"
        x-bind:class="{ 'loading': isSubmitting }"
    >
        <span class="lab" x-show="!isSubmitting">{{ __('Sign in') }}</span>
        <span class="spn" x-show="isSubmitting" x-cloak aria-hidden="true"><i></i></span>
    </button>
</form>

<div class="divider" style="--i:5">
    <span>{{ __('or continue with') }}</span>
</div>

<a
    href="{{ route('auth.google', [], false) }}"
    class="btn-google"
    style="--i:5.5"
    title="{{ __('Sign in with Google') }}"
>
    <svg class="google-svg" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true">
        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
    </svg>
    <span>{{ __('Sign in with Google') }}</span>
</a>

<p class="legal-note">
    {{ __('By signing in, you agree to our') }}
    <a href="{{ route('terms.service') }}" target="_blank" rel="noopener">{{ __('Terms of Service') }}</a>
    {{ __('and') }}
    <a href="{{ route('privacy.policy') }}" target="_blank" rel="noopener">{{ __('Privacy Policy') }}</a>.
</p>
@endsection

@push('scripts')
<script>
    // Reset posisi chatbot ke kanan-bawah tiap tiba di halaman login
    try {
        Object.keys(localStorage)
            .filter((k) => k.indexOf('3dy.ai.v2.pos.') === 0
                         || k.indexOf('3dy.ai.v2.chatoff.') === 0)
            .forEach((k) => localStorage.removeItem(k));
    } catch (e) {}
</script>
@endpush
