@extends('admin.layout')
@section('title','Categories')
@section('content')
<h1>Category Management</h1>
<form class="admin-form admin-inline-form" method="POST" action="{{ route('admin.categories.store') }}">@csrf<input name="name" placeholder="Category name" required><input name="icon" placeholder="Font Awesome icon name"><button class="btn">Add Category</button></form>
<div class="table-wrap"><table class="admin-table"><thead><tr><th>Category</th><th>Slug</th><th>Manage</th></tr></thead><tbody>
@foreach($categories as $category)<tr><td><form class="admin-inline-form" method="POST" action="{{ route('admin.categories.update',$category) }}">@csrf @method('PATCH')<input name="name" value="{{ $category->name }}" required><input name="icon" value="{{ $category->icon }}" placeholder="Icon"><button class="btn">Save</button></form></td><td>{{ $category->slug }}</td><td><form method="POST" action="{{ route('admin.categories.destroy',$category) }}" onsubmit="return confirm('Delete this category?')">@csrf @method('DELETE')<button class="admin-delete">Delete</button></form></td></tr>@endforeach
</tbody></table></div>
@endsection
