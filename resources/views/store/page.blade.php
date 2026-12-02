@extends('store.layout')
@section('title',str_replace(['-','_'],' ',ucwords($page)))
@section('content')
<section class="page-banner"><div class="container"><h1>{{ str_replace(['-','_'],' ',ucwords($page)) }}</h1>
    @if(in_array($page, ['payment', 'shipping'], true))
        <a class="page-back-link" href="{{ route('page', 'services') }}"><i class="fa-solid fa-arrow-left"></i> Back to Our Services</a>
    @endif
</div></section>
<div class="page-content"><h2>{{ config('app.name','edusales') }}</h2><p>Welcome to edusales, a trusted online destination for books, notebooks, pens, school accessories, bags and complete student packages across Bangladesh.</p><p>For assistance, please contact our support team by phone or email.</p></div>
@endsection
