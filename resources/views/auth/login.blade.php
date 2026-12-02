@extends('store.layout')
@section('title','Login')
@section('content')
<div class="auth-page"><form method="POST" action="{{ route('login') }}" class="auth-box">@csrf<h1>Login to edusales</h1>@if($errors->any())<p style="color:#b42318">{{ $errors->first() }}</p>@endif<label>Email Address</label><input type="email" name="email" value="{{ old('email') }}" required><label>Password</label><input type="password" name="password" required><label><input type="checkbox" name="remember" style="width:auto;height:auto"> Remember me</label><button class="btn" style="margin-top:18px">Login</button><p>New customer? <a href="{{ route('register') }}" style="color:var(--green)">Create account</a></p></form></div>
@endsection
