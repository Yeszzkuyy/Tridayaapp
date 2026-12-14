@extends('layouts.auth')

@section('title', __('Reset Password'))
@section('heading', __('Reset Password'))
@section('subheading', __('Choose a new password for your account'))

@section('content')
<form
    method="POST"
    action="{{ route('password.store') }}"
    x-data="{ isSubmitting: false }"
    x-on:submit="isSubmitting = true"
    novalidate
>
    @csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">

    <div class="field" style="--i:1">
        <label class="t" for="email">{{ __('Email') }}</label>
        <div class="box{{ $errors->has('email') ? ' bad' : '' }}">
            <span class="box-ring" aria-hidden="true"></span>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email', $request->email) }}"
                placeholder="name@company.com"
                required
                inputmode="email"
                autocomplete="email"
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

    <div x-data="{ showPassword: false }" class="field" style="--i:2">
        <label class="t" for="password">{{ __('New Password') }}</label>
        <div class="box{{ $errors->has('password') ? ' bad' : '' }}">
            <span class="box-ring" aria-hidden="true"></span>
            <input
                id="password"
                type="password"
                :type="showPassword ? 'text' : 'password'"
                name="password"
                required
                autocomplete="new-password"
                autocapitalize="none"
                spellcheck="false"
                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                aria-describedby="password-error"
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
        <div id="password-error" aria-live="polite">
            <x-input-error :messages="$errors->get('password')" class="msg" />
        </div>
    </div>

    <div x-data="{ showConfirmPassword: false }" class="field" style="--i:3">
        <label class="t" for="password_confirmation">{{ __('Confirm new password') }}</label>
        <div class="box{{ $errors->has('password_confirmation') ? ' bad' : '' }}">
            <span class="box-ring" aria-hidden="true"></span>
            <input
                id="password_confirmation"
                type="password"
                :type="showConfirmPassword ? 'text' : 'password'"
                name="password_confirmation"
                required
                autocomplete="new-password"
                autocapitalize="none"
                spellcheck="false"
                aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}"
                aria-describedby="password_confirmation-error"
            >
            <button
                type="button"
                x-on:click="showConfirmPassword = !showConfirmPassword"
                aria-label="{{ __('Show password') }}"
                :aria-label="showConfirmPassword ? '{{ __('Hide password') }}' : '{{ __('Show password') }}'"
                :aria-pressed="showConfirmPassword"
                aria-controls="password_confirmation"
                class="eye"
            >
                <svg x-show="!showConfirmPassword" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg x-show="showConfirmPassword" x-cloak viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A9.7 9.7 0 0112 5c6.4 0 10 7 10 7a17 17 0 01-3.2 4M6.5 6.7C3.7 8.5 2 12 2 12s3.6 7 10 7c1.7 0 3.2-.4 4.5-1M9.9 9.9a3 3 0 004.2 4.2"/></svg>
            </button>
        </div>
        <div id="password_confirmation-error" aria-live="polite">
            <x-input-error :messages="$errors->get('password_confirmation')" class="msg" />
        </div>
    </div>

    <button
        type="submit"
        class="btn"
        aria-label="{{ __('Reset Password') }}"
        style="--i:4"
        x-bind:disabled="isSubmitting"
        x-bind:aria-busy="isSubmitting"
        x-bind:class="{ 'loading': isSubmitting }"
    >
        <span class="lab" x-show="!isSubmitting">{{ __('Reset Password') }}</span>
        <span class="spn" x-show="isSubmitting" x-cloak aria-hidden="true"><i></i></span>
    </button>

    <p class="foot-link" style="--i:5">
        <a class="login-link" href="{{ route('login') }}">{{ __('Back to Login') }}</a>
    </p>

</form>
@endsection
