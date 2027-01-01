@extends('store.layout')
@section('title','Order Details')
@section('content')
<section class="page-banner"><div class="container"><h1>Order {{ $order->order_number }}</h1></div></section>
<div class="container" style="padding:40px 0">
    @if(session('error'))
        <p class="checkout-errors" role="alert">{{ session('error') }}</p>
    @endif
    <p>Status: <strong>{{ ucfirst($order->status) }}</strong></p>
    <p>Payment method: {{ $order->payment_method }}</p>
    <p>Payment status: <strong>{{ ucfirst($order->payment_status) }}</strong></p>
    @if($order->payment_method === 'bKash' && $order->payment_status === 'pending')
        <p class="payment-note">Your bKash transaction ID has been submitted. The store will verify it before marking this payment as paid.</p>
    @endif
    @if($order->transaction_id)
        <p>Transaction reference: {{ $order->transaction_id }}</p>
    @endif
    <table class="admin-table">
        <thead><tr><th>Product</th><th>Price</th><th>Quantity</th><th>Total</th></tr></thead>
        <tbody>
            @foreach($order->items as $item)
                <tr><td>{{ $item->name }}</td><td>৳{{ number_format($item->price, 2) }}</td><td>{{ $item->quantity }}</td><td>৳{{ number_format($item->total, 2) }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <h3 style="text-align:right">Grand Total: ৳{{ number_format($order->total, 2) }}</h3>
</div>
@endsection
