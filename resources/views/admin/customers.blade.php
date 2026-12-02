@extends('admin.layout')
@section('title','Customers')
@section('content')
<h1>Customer Management</h1><div class="table-wrap"><table class="admin-table"><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Registered</th><th>Account</th></tr></thead><tbody>
@foreach($customers as $customer)<tr><td>{{ $customer->name }}</td><td>{{ $customer->email }}</td><td>{{ $customer->phone }}</td><td>{{ $customer->created_at->format('d M Y') }}</td><td><form method="POST" action="{{ route('admin.customers.status',$customer) }}">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $customer->is_active ? 0 : 1 }}"><button class="btn">{{ $customer->is_active ? 'Disable account' : 'Enable account' }}</button></form></td></tr>@endforeach
</tbody></table></div>{{ $customers->links() }}
@endsection
