@extends('layouts.auth')

@section('title', __('Pending Approval'))
@section('heading', __('Pending Approval'))
@section('subheading', __('Waiting for Admin Approval'))

@section('content')
<div class="pending-wrap" style="--i:1">
    @if($user?->avatar_url)
        <img class="pending-avatar" src="{{ $user->avatar_url }}" alt="{{ $user->name }}">
    @else
        <div class="pending-initial">{{ strtoupper(substr($user?->name ?? 'U', 0, 1)) }}</div>
    @endif

    <h2 class="pending-name">{{ $user?->name ?? __('New User') }}</h2>
    <p class="pending-email">{{ $user?->email }}</p>

    <p class="lead">
        {{ __('Your account is connected. To start accessing the system, your account requires permissions and is currently being processed by an administrator.') }}
    </p>

    @if (Route::has('pending.name.update'))
        <form method="POST" action="{{ route('pending.name.update') }}" class="pending-name-form" style="--i:3">
            @csrf
            @method('PUT')

            <div class="field">
                <label class="t" for="pending-name">{{ __('Full name') }}</label>
                <div class="box{{ $errors->has('name') ? ' bad' : '' }}">
                    <input
                        id="pending-name"
                        type="text"
                        name="name"
                        value="{{ old('name', $user?->name) }}"
                        placeholder="{{ __('Example: Agil Nurohman') }}"
                        required
                        maxlength="60"
                        autocomplete="name"
                        aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                        aria-describedby="pending-name-error"
                    >
                </div>
                <div id="pending-name-error" aria-live="polite">
                    <x-input-error :messages="$errors->get('name')" class="msg" />
                </div>
                <p class="pending-hint">{{ __('This name appears on quotations, BAST, and other official documents.') }}</p>
            </div>

            <button type="submit" class="btn">
                <span class="lab">{{ __('Save Full Name') }}</span>
            </button>
        </form>
    @endif

    <div class="actions actions-col">
        <a class="btn" href="{{ route('dashboard') }}">
            <span class="lab">{{ __('Check Access Status') }}</span>
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-ghost">{{ __('Sign Out') }}</button>
        </form>
    </div>
</div>
@endsection
