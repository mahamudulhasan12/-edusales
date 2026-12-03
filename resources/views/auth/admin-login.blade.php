@extends('store.layout')
@section('title', 'Admin Login')
@section('content')
<div class="auth-page"><form method="POST" action="{{ route('admin.login.submit') }}" class="auth-box">@csrf<h1>Admin Login</h1>@if($errors->any())<p style="color:#b42318">{{ $errors->first() }}</p>@endif<label>Email Address</label><input type="email" name="email" value="{{ old('email') }}" required><label>Password</label><input type="password" name="password" required><label><input type="checkbox" name="remember" style="width:auto;height:auto"> Remember me</label><button class="btn" style="margin-top:18px">Login to Admin Panel</button><p>Customer? <a href="{{ route('login') }}" style="color:var(--green)">Customer login</a></p></form></div>
@endsection
