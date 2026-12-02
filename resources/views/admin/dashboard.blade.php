@extends('admin.layout')
@section('title','Dashboard')
@section('content')
<h1>Dashboard</h1><div class="stat-grid"><div class="stat-card">Total Revenue<strong>৳{{ number_format($sales) }}</strong></div><div class="stat-card">Total Orders<strong>{{ $orders }}</strong></div><div class="stat-card">Pending Orders<strong>{{ $pending }}</strong></div><div class="stat-card">Completed Orders<strong>{{ $completed }}</strong></div><div class="stat-card">Customers<strong>{{ $customers }}</strong></div><div class="stat-card">Products<strong>{{ $products }}</strong></div><a class="stat-card" href="{{ route('admin.inventory') }}">Low stock<strong>{{ $lowStock }}</strong></a><a class="stat-card" href="{{ route('admin.reviews') }}">Pending reviews<strong>{{ $reviews }}</strong></a></div>
<h2 style="margin-top:30px">Recent Orders</h2><table class="admin-table"><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th></tr></thead><tbody>@foreach($recent as $order)<tr><td>{{ $order->order_number }}</td><td>{{ $order->customer_name }}</td><td>৳{{ number_format($order->total) }}</td><td>{{ ucfirst($order->status) }}</td></tr>@endforeach</tbody></table>
@endsection
