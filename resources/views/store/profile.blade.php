@extends('store.layout')
@section('title', 'My Profile')
@section('content')
<section class="page-banner"><div class="container"><h1>My Profile</h1></div></section>
<div class="container profile-page profile-overview">
    <section class="profile-card profile-overview-card">
        @if($user->profile_image)
            <img class="profile-avatar" src="{{ asset('storage/'.$user->profile_image) }}" alt="{{ $user->name }} profile photo">
        @else
            <div class="profile-avatar profile-avatar-placeholder" aria-hidden="true"><i class="fa-solid fa-user"></i></div>
        @endif

        <div class="profile-overview-information">
            <h2>Registration Information</h2>
            <ul class="profile-overview-values">
                <li>{{ $user->name }}</li>
                @if($user->email !== null && $user->email !== '')
                    <li>{{ $user->email }}</li>
                @endif
                @if($user->phone !== null && $user->phone !== '')
                    <li>{{ $user->phone }}</li>
                @endif
                @if($user->address !== null && $user->address !== '')
                    <li>{{ $user->address }}</li>
                @endif
                @if($user->description !== null && $user->description !== '')
                    <li>{{ $user->description }}</li>
                @endif
            </ul>
        </div>

        <div class="profile-actions">
            <a class="btn" href="{{ route('profile.edit') }}">Update Profile</a>
            <a class="btn btn-yellow" href="{{ route('shop') }}">View Products</a>
            <a class="profile-orders-link" href="{{ route('orders.index') }}">View my orders</a>
        </div>
    </section>
</div>
@endsection
