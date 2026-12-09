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
