@extends('store.layout')
@section('title', 'Update Profile')
@section('content')
<section class="page-banner"><div class="container"><h1>Update Profile</h1></div></section>
<div class="container profile-page">
    <section class="profile-card">
        @if($user->profile_image)
            <img class="profile-avatar" src="{{ asset('storage/'.$user->profile_image) }}" alt="{{ $user->name }} profile photo">
        @else
            <div class="profile-avatar profile-avatar-placeholder" aria-hidden="true"><i class="fa-solid fa-user"></i></div>
        @endif
        <h2>{{ $user->name }}</h2>
        <form class="profile-photo-form" method="POST" action="{{ route('profile.photo') }}" enctype="multipart/form-data">
            @csrf
            @method('PATCH')
            <label for="profile-image">Profile image</label>
            <input id="profile-image" type="file" name="profile_image" accept="image/jpeg,image/png,image/webp" required>
            @error('profile_image')<span class="field-error">{{ $message }}</span>@enderror
            <button class="btn" type="submit">Upload image</button>
        </form>
    </section>
    <section class="profile-details">
        <h2>Edit Registration Information</h2>
        <form class="profile-update-form" method="POST" action="{{ route('profile.update') }}">
            @csrf
            @method('PATCH')
            <label for="profile-name">Full name
                <input id="profile-name" name="name" value="{{ old('name', $user->name) }}" maxlength="100" autocomplete="name" required>
                @error('name')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <label for="profile-email">Email address
                <input id="profile-email" type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="255" autocomplete="email">
                @error('email')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <label for="profile-phone">Phone number
                <input id="profile-phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="20" autocomplete="tel">
                @error('phone')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <label class="full" for="profile-address">Address
                <textarea id="profile-address" name="address" rows="3" maxlength="2000" autocomplete="street-address">{{ old('address', $user->address) }}</textarea>
                @error('address')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <label class="full" for="profile-description">Description
                <textarea id="profile-description" name="description" rows="3" maxlength="2000">{{ old('description', $user->description) }}</textarea>
                @error('description')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <button class="btn" type="submit">Save Profile</button>
        </form>
        <a class="btn btn-yellow" href="{{ route('profile') }}">Back to Profile</a>
    </section>
</div>
@endsection
