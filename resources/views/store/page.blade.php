@extends('store.layout')
@section('title',str_replace(['-','_'],' ',ucwords($page)))
@section('content')
<section class="page-banner"><div class="container"><h1>{{ str_replace(['-','_'],' ',ucwords($page)) }}</h1>
    @if(in_array($page, ['payment', 'shipping'], true))
        <a class="page-back-link" href="{{ route('page', 'services') }}"><i class="fa-solid fa-arrow-left"></i> Back to Our Services</a>
    @endif
</div></section>
<div class="page-content">
    @if($page === 'payment')
        <h2>Payment options</h2>
        <p>Choose Cash on Delivery or pay by bKash Send Money using the store number shown at checkout.</p>
        <p>After sending the order total, enter the bKash transaction ID at checkout. The store will verify the transfer before marking the order as paid. Never share your bKash PIN or OTP.</p>
    @else
        <h2>{{ config('app.name','edusales') }}</h2>
        <p>Welcome to edusales, a trusted online destination for books, notebooks, pens, school accessories, bags and complete student packages across Bangladesh.</p>
        <p>For assistance, please contact our support team by phone or email.</p>
    @endif
</div>
@endsection
