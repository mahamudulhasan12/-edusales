@extends('admin.layout')
@section('title','Payments')
@section('content')
<h1>Payment Management</h1><p>Verify submitted bKash transaction IDs in your account before marking an order as paid.</p>
<div class="table-wrap"><table class="admin-table"><thead><tr><th>Order</th><th>Customer</th><th>Method</th><th>Amount</th><th>Payment status and transaction ID</th></tr></thead><tbody>
@forelse($orders as $order)<tr><td>{{ $order->order_number }}</td><td>{{ $order->customer_name }}</td><td>{{ $order->payment_method }}</td><td>৳{{ number_format($order->total,2) }}</td><td><form class="admin-inline-form" method="POST" action="{{ route('admin.payments.update',$order) }}">@csrf @method('PATCH')<select name="payment_status"><option value="pending" @selected($order->payment_status==='pending')>Pending</option><option value="paid" @selected($order->payment_status==='paid')>Paid</option><option value="failed" @selected($order->payment_status==='failed')>Failed</option><option value="refunded" @selected($order->payment_status==='refunded')>Refunded</option></select><input name="transaction_id" value="{{ $order->transaction_id }}" placeholder="Submitted transaction ID"><button class="btn">Save</button></form></td></tr>@empty<tr><td colspan="5">No payments yet.</td></tr>@endforelse
</tbody></table></div>{{ $orders->links() }}
@endsection
