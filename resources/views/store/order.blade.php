@extends('store.layout')
@section('title','Order Details')
@section('content')
<section class="page-banner"><div class="container"><h1>Order {{ $order->order_number }}</h1></div></section><div class="container" style="padding:40px 0"><p>Status: <strong>{{ ucfirst($order->status) }}</strong></p><p>Payment: {{ $order->payment_method }}</p><table class="admin-table"><thead><tr><th>Product</th><th>Price</th><th>Quantity</th><th>Total</th></tr></thead><tbody>@foreach($order->items as $item)<tr><td>{{ $item->name }}</td><td>৳{{ number_format($item->price) }}</td><td>{{ $item->quantity }}</td><td>৳{{ number_format($item->total) }}</td></tr>@endforeach</tbody></table><h3 style="text-align:right">Grand Total: ৳{{ number_format($order->total) }}</h3></div>
@endsection
