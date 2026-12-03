@extends('admin.layout')
@section('title', 'Customer Login Info')
@section('content')
<h1>Customer Login &amp; Profile Information</h1>
<div class="table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Login email</th>
                <th>Login phone</th>
                <th>Address</th>
                <th>Description</th>
                <th>Registered</th>
                <th>Account</th>
            </tr>
        </thead>
        <tbody>
            @forelse($customers as $customer)
                <tr>
                    <td>{{ $customer->name }}</td>
                    <td>{{ $customer->email ?: 'Not provided' }}</td>
                    <td>{{ $customer->phone ?: 'Not provided' }}</td>
                    <td>{{ $customer->address ?: 'Not provided' }}</td>
                    <td>{{ $customer->description ?: 'Not provided' }}</td>
                    <td>{{ $customer->created_at->format('d M Y') }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.customers.status', $customer) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="is_active" value="{{ $customer->is_active ? 0 : 1 }}">
                            <button class="btn">{{ $customer->is_active ? 'Disable account' : 'Enable account' }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">No customer accounts have registered yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $customers->links() }}
@endsection
