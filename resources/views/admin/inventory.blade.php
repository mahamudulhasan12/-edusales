@extends('admin.layout')
@section('title','Low Stock')
@section('content')
<h1>Low Stock Inventory</h1><p>Products with five or fewer units are shown here.</p>
<div class="table-wrap"><table class="admin-table"><thead><tr><th>Product</th><th>Current stock</th><th>Update stock</th></tr></thead><tbody>
@forelse($products as $product)<tr><td>{{ $product->name }}</td><td>{{ $product->stock }}</td><td><form class="admin-inline-form" method="POST" action="{{ route('admin.inventory.update',$product) }}">@csrf @method('PATCH')<input name="stock" type="number" min="0" value="{{ $product->stock }}" required><button class="btn">Update</button></form></td></tr>@empty<tr><td colspan="3">No low-stock products.</td></tr>@endforelse
</tbody></table></div>{{ $products->links() }}
@endsection
