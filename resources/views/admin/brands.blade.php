@extends('admin.layout')
@section('title','Brands')
@section('content')
<h1>Brand Management</h1>
<form class="admin-form admin-inline-form" method="POST" action="{{ route('admin.brands.store') }}">@csrf<input name="name" placeholder="Brand name" required><button class="btn">Add brand</button></form>
<div class="table-wrap"><table class="admin-table"><thead><tr><th>Brand</th><th>Slug</th><th>Manage</th></tr></thead><tbody>
@foreach($brands as $brand)<tr><td><form class="admin-inline-form" method="POST" action="{{ route('admin.brands.update',$brand) }}">@csrf @method('PATCH')<input name="name" value="{{ $brand->name }}" required><button class="btn">Save</button></form></td><td>{{ $brand->slug }}</td><td><form method="POST" action="{{ route('admin.brands.destroy',$brand) }}" onsubmit="return confirm('Delete this brand?')">@csrf @method('DELETE')<button class="admin-delete">Delete</button></form></td></tr>@endforeach
</tbody></table></div>
@endsection
