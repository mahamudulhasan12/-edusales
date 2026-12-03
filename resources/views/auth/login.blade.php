@extends('store.layout')
@section('title', 'Login')
@section('content')
<div class="auth-page">
    <form method="POST" action="{{ route('login') }}" class="auth-box">
        @csrf
        <h1>Customer Login</h1>
        @if($errors->any())<p class="field-error">{{ $errors->first() }}</p>@endif
        <label for="contact">Email or Phone</label>
        <input id="contact" type="text" name="contact" value="{{ old('contact') }}" autocomplete="username" required>
        <label for="login-password">Password</label>
        <div class="password-field">
            <input id="login-password" type="password" name="password" autocomplete="current-password" required>
            <button class="password-toggle" type="button" data-password-toggle="login-password" data-password-label="password" aria-label="Show password" aria-pressed="false"><i class="fa-solid fa-eye" data-password-icon aria-hidden="true"></i></button>
        </div>
        <label><input type="checkbox" name="remember" style="width:auto;height:auto"> Remember me</label>
        <button class="btn" style="margin-top:18px">Login</button>
        <p>New customer? <a href="{{ route('register') }}" style="color:var(--green)">Create account</a></p>
    </form>
</div>
@endsection
