@extends('layouts.auth')

@section('title', __('Verify Email'))
@section('heading', __('Verify Email'))
@section('subheading', __('Thanks for signing up!'))

@section('custom-status')
    @if (session('status') == 'verification-link-sent')
        <div class="status" role="status" style="--i:0">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </div>
    @endif
@endsection

@section('content')
<p class="lead" style="--i:1">
    {{ __('Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
</p>

<div class="actions" style="--i:2">
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="btn">
            <span class="lab">{{ __('Resend Verification') }}</span>
        </button>
    </form>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn-ghost">{{ __('Log Out') }}</button>
    </form>
</div>
@endsection
