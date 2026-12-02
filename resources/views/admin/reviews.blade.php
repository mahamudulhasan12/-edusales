@extends('admin.layout')
@section('title','Reviews')
@section('content')
<h1>Review Management</h1><div class="table-wrap"><table class="admin-table"><thead><tr><th>Product</th><th>Customer</th><th>Rating</th><th>Review</th><th>Purchase</th><th>Status</th><th>Actions</th></tr></thead><tbody>
@forelse($reviews as $review)<tr><td>{{ $review->product->name }}</td><td>{{ $review->user->name }}</td><td>{{ $review->rating }}/5</td><td>{{ $review->body }}</td><td>{{ $review->verified_purchase ? 'Verified' : 'Unverified' }}</td><td>{{ $review->is_approved ? 'Approved' : 'Pending' }}</td><td>@unless($review->is_approved)<form method="POST" action="{{ route('admin.reviews.approve',$review) }}">@csrf @method('PATCH')<button class="btn">Approve</button></form>@endunless<form method="POST" action="{{ route('admin.reviews.destroy',$review) }}" onsubmit="return confirm('Delete this review?')">@csrf @method('DELETE')<button class="admin-delete">Delete</button></form></td></tr>@empty<tr><td colspan="7">No reviews yet.</td></tr>@endforelse
</tbody></table></div>{{ $reviews->links() }}
@endsection
