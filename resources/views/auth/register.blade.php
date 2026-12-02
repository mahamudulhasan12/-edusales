@extends('store.layout')
@section('title','Registration')
@section('content')
<div class="auth-page"><form method="POST" action="{{ route('register') }}" class="auth-box">@csrf<h1>Create Account</h1>@foreach($errors->all() as $error)<p style="color:#b42318">{{ $error }}</p>@endforeach<label>Full Name</label><input name="name" value="{{ old('name') }}" required><label>Email Address</label><input type="email" name="email" value="{{ old('email') }}" required><label>Phone Number</label><input name="phone" value="{{ old('phone') }}" required><label>Password</label><input type="password" name="password" required><label>Confirm Password</label><input type="password" name="password_confirmation" required><button class="btn" style="margin-top:12px">Register</button><p>Already registered? <a href="{{ route('login') }}" style="color:var(--green)">Login</a></p></form></div>
@endsection
