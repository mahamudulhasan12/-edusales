@extends('store.layout')
@section('title', 'Registration')
@section('content')
<div class="auth-page">
    <form method="POST" action="{{ route('register') }}" class="auth-box">
        @csrf
        <h1>Create Account</h1>
        @foreach($errors->all() as $error)<p class="field-error">{{ $error }}</p>@endforeach
        <label for="register-name">Full Name</label>
        <input id="register-name" name="name" value="{{ old('name') }}" autocomplete="name" required>
        <label for="register-contact">Email or Phone</label>
        <input id="register-contact" type="text" name="contact" value="{{ old('contact') }}" autocomplete="username" required>
        <label for="register-password">Password</label>
        <div class="password-field">
            <input id="register-password" type="password" name="password" autocomplete="new-password" required>
            <button class="password-toggle" type="button" data-password-toggle="register-password" data-password-label="password" aria-label="Show password" aria-pressed="false"><i class="fa-solid fa-eye" data-password-icon aria-hidden="true"></i></button>
        </div>
        <label for="register-password-confirmation">Confirm Password</label>
        <div class="password-field">
            <input id="register-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
            <button class="password-toggle" type="button" data-password-toggle="register-password-confirmation" data-password-label="confirm password" aria-label="Show confirm password" aria-pressed="false"><i class="fa-solid fa-eye" data-password-icon aria-hidden="true"></i></button>
        </div>
        <button class="btn" style="margin-top:12px">Register</button>
        <p>Already registered? <a href="{{ route('login') }}" style="color:var(--green)">Login</a></p>
    </form>
</div>
@endsection
