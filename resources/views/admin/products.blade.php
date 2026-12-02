@extends('admin.layout')
@section('title','Products')
@section('content')
<h1>Product Management</h1>
<form class="admin-form" method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data">
    @csrf
    <h3>Add a product</h3>
    <div class="admin-fields">
        <input name="name" placeholder="Product name" value="{{ old('name') }}" required>
        <select name="category_id"><option value="">Choose category</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select>
        <select name="brand_id"><option value="">Choose brand</option>@foreach($brands as $brand)<option value="{{ $brand->id }}">{{ $brand->name }}</option>@endforeach</select>
        <input name="price" type="number" step=".01" min="0" placeholder="Price" required>
        <input name="discount_price" type="number" step=".01" min="0" placeholder="Discount price">
        <input name="stock" type="number" min="0" placeholder="Stock" required>
        <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp">
    </div>
    <textarea name="description" placeholder="Description"></textarea>
    <textarea name="specifications" placeholder="Specifications"></textarea>
    <label><input type="checkbox" name="is_featured" value="1"> Featured product</label>
    <button class="btn">Add Product</button>
</form>
<div class="table-wrap"><table class="admin-table"><thead><tr><th>Image</th><th>Name</th><th>Price</th><th>Stock</th><th>Manage</th></tr></thead><tbody>
@foreach($products as $product)
    <tr>
        <td><img src="{{ $product->image ?: 'https://images.unsplash.com/photo-1455390582262-044cdead277a?w=100' }}" alt="" style="width:48px;height:48px;object-fit:cover"></td>
        <td>{{ $product->name }}<br><small>{{ $product->category?->name }} · {{ $product->brand?->name }}</small></td>
        <td>৳{{ number_format($product->discount_price ?: $product->price) }}</td>
        <td>{{ $product->stock }}</td>
        <td><details><summary>Edit</summary>
            <form class="admin-edit-form" method="POST" action="{{ route('admin.products.update',$product) }}" enctype="multipart/form-data">
                @csrf @method('PATCH')
                <input name="name" value="{{ $product->name }}" required>
                <select name="category_id"><option value="">No category</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected($product->category_id===$category->id)>{{ $category->name }}</option>@endforeach</select>
                <select name="brand_id"><option value="">No brand</option>@foreach($brands as $brand)<option value="{{ $brand->id }}" @selected($product->brand_id===$brand->id)>{{ $brand->name }}</option>@endforeach</select>
                <input name="price" type="number" step=".01" min="0" value="{{ $product->price }}" required>
                <input name="discount_price" type="number" step=".01" min="0" value="{{ $product->discount_price }}">
                <input name="stock" type="number" min="0" value="{{ $product->stock }}" required>
                <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp">
                <textarea name="description" placeholder="Description">{{ $product->description }}</textarea>
                <textarea name="specifications" placeholder="Specifications">{{ $product->specifications }}</textarea>
                <label><input type="checkbox" name="is_featured" value="1" @checked($product->is_featured)> Featured</label>
                <button class="btn">Save changes</button>
            </form>
        </details>
        <form method="POST" action="{{ route('admin.products.destroy',$product) }}" onsubmit="return confirm('Delete this product?')">@csrf @method('DELETE')<button class="admin-delete">Delete</button></form></td>
    </tr>
@endforeach
</tbody></table></div>{{ $products->links() }}
@endsection
