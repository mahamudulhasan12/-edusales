@extends('store.layout')
@section('title','My Orders')
@section('content')
<section class="page-banner"><div class="container"><h1>My Orders</h1></div></section><div class="container" style="padding:40px 0"><table class="admin-table"><thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>@foreach($orders as $order)<tr><td>{{ $order->order_number }}</td><td>{{ $order->created_at->format('d M Y') }}</td><td>৳{{ number_format($order->total) }}</td><td>{{ ucfirst($order->status) }}</td><td><a href="{{ route('orders.show',$order) }}" style="color:var(--green)">View</a></td></tr>@endforeach</tbody></table></div>
@endsection
