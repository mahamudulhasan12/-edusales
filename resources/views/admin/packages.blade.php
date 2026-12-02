@extends('admin.layout')
@section('title','Packages')
@section('content')
<h1>Student Package Management</h1>
<form class="admin-form" method="POST" action="{{ route('admin.packages.store') }}" enctype="multipart/form-data">@csrf
    <h3>Create a package</h3><div class="admin-fields">
        <input name="name" placeholder="Package name" required>
        <input name="price" type="number" min="0" step=".01" placeholder="Price" required>
        <input name="discount_price" type="number" min="0" step=".01" placeholder="Discount price">
        <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp">
    </div><textarea name="description" placeholder="Package description"></textarea>
    <label>Included products</label><select name="product_ids[]" multiple size="5" class="admin-product-select">@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->name }}</option>@endforeach</select>
    <button class="btn">Create package</button>
</form>
<div class="package-admin-grid">@foreach($packages as $package)
    <details class="admin-form package-admin-card"><summary><strong>{{ $package->name }}</strong> · ৳{{ number_format($package->discount_price ?: $package->price) }}</summary>
        <form class="admin-edit-form" method="POST" action="{{ route('admin.packages.update',$package) }}" enctype="multipart/form-data">@csrf @method('PATCH')
            <input name="name" value="{{ $package->name }}" required>
            <input name="price" type="number" min="0" step=".01" value="{{ $package->price }}" required>
            <input name="discount_price" type="number" min="0" step=".01" value="{{ $package->discount_price }}">
            <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp">
            <textarea name="description">{{ $package->description }}</textarea>
            <label>Included products</label><select name="product_ids[]" multiple size="5" class="admin-product-select">@foreach($products as $product)<option value="{{ $product->id }}" @selected(in_array($product->id, $package->product_ids ?? []))>{{ $product->name }}</option>@endforeach</select>
            <button class="btn">Save changes</button>
        </form>
        <form method="POST" action="{{ route('admin.packages.destroy',$package) }}" onsubmit="return confirm('Delete this package?')">@csrf @method('DELETE')<button class="admin-delete">Delete package</button></form>
    </details>
@endforeach</div>
@endsection
