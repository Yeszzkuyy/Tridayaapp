@extends('layouts.auth')

@section('title', __('Confirm Password'))
@section('heading', __('Confirm Password'))
@section('heading_size', 'compact')
@section('subheading', __('This is a secure area. Please confirm your password before continuing.'))

@section('content')
<form
    method="POST"
    action="{{ route('password.confirm') }}"
    x-data="{ isSubmitting: false }"
    x-on:submit="isSubmitting = true"
    novalidate
>
    @csrf

    <div x-data="{ showPassword: false }" class="field" style="--i:1">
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

    <button
        type="submit"
        class="btn"
        aria-label="{{ __('Confirm') }}"
        style="--i:2"
        x-bind:disabled="isSubmitting"
        x-bind:aria-busy="isSubmitting"
        x-bind:class="{ 'loading': isSubmitting }"
    >
        <span class="lab" x-show="!isSubmitting">{{ __('Confirm') }}</span>
        <span class="spn" x-show="isSubmitting" x-cloak aria-hidden="true"><i></i></span>
    </button>

</form>
@endsection
