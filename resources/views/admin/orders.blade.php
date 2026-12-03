@extends('admin.layout')
@section('title', 'Orders')
@section('content')
<h1>Order Management</h1>
<div class="table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Order</th>
                <th>Customer</th>
                <th>Phone</th>
                <th>Total</th>
                <th>Status</th>
                <th>Details</th>
            </tr>
        </thead>
        <tbody>
            @forelse($orders as $order)
                <tr>
                    <td>{{ $order->order_number }}</td>
                    <td>{{ $order->customer_name }}</td>
                    <td>{{ $order->phone }}</td>
                    <td>৳{{ number_format($order->total) }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.orders.update', $order) }}">
                            @csrf
                            @method('PATCH')
                            <select name="status" onchange="this.form.submit()">
                                <option @selected($order->status === 'pending')>pending</option>
                                <option @selected($order->status === 'confirmed')>confirmed</option>
                                <option @selected($order->status === 'processing')>processing</option>
                                <option @selected($order->status === 'shipped')>shipped</option>
                                <option @selected($order->status === 'delivered')>delivered</option>
                                <option @selected($order->status === 'cancelled')>cancelled</option>
                            </select>
                        </form>
                    </td>
                    <td>
                        <details>
                            <summary>View details</summary>
                            <h4>Order contact and delivery details</h4>
                            <p><strong>Email:</strong> {{ $order->email ?: 'Not provided' }}</p>
                            <p><strong>Phone:</strong> {{ $order->phone }}</p>
                            <p><strong>Address:</strong> {{ $order->address }}</p>
                            <p><strong>District:</strong> {{ $order->district }}</p>
                            <p><strong>Upazila:</strong> {{ $order->upazila }}</p>
                            <p><strong>Order notes:</strong> {{ $order->notes ?: 'Not provided' }}</p>

                            @if($order->user)
                                <h4>Registered account details</h4>
                                <p><strong>Name:</strong> {{ $order->user->name }}</p>
                                <p><strong>Email:</strong> {{ $order->user->email ?: 'Not provided' }}</p>
                                <p><strong>Phone:</strong> {{ $order->user->phone ?: 'Not provided' }}</p>
                                <p><strong>Profile address:</strong> {{ $order->user->address ?: 'Not provided' }}</p>
                                <p><strong>Description:</strong> {{ $order->user->description ?: 'Not provided' }}</p>
                            @endif

                            <h4>Items</h4>
                            <ul>
                                @forelse($order->items as $item)
                                    <li>{{ $item->name }} x {{ $item->quantity }} - ৳{{ number_format($item->total) }}</li>
                                @empty
                                    <li>No items recorded.</li>
                                @endforelse
                            </ul>
                        </details>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">No orders have been placed yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $orders->links() }}
@endsection
