@extends('layouts.auth')

@section('title', __('Forgot Password'))
@section('heading', __('Forgot Password'))
@section('subheading', __('Enter your email to receive a reset link'))

@section('content')
<form
    method="POST"
    action="{{ route('password.email') }}"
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

    <button
        type="submit"
        class="btn"
        aria-label="{{ __('Send Reset Link') }}"
        style="--i:2"
        x-bind:disabled="isSubmitting"
        x-bind:aria-busy="isSubmitting"
        x-bind:class="{ 'loading': isSubmitting }"
    >
        <span class="lab" x-show="!isSubmitting">{{ __('Send Reset Link') }}</span>
        <span class="spn" x-show="isSubmitting" x-cloak aria-hidden="true"><i></i></span>
    </button>

    <p class="foot-link" style="--i:3">
        <a class="login-link" href="{{ route('login') }}">{{ __('Back to Login') }}</a>
    </p>

</form>
@endsection
