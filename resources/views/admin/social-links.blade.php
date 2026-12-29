@extends('admin.layout')
@section('title', 'Social Links')
@section('content')
<h1>Social Links</h1>
<p>Add the HTTPS profile or contact URL for each platform. Leave a field blank to hide its link from the website.</p>
<form class="admin-form" method="POST" action="{{ route('admin.social-links.update') }}">
    @csrf
    @method('PATCH')
    <div class="admin-fields social-links-fields">
        <label>Facebook URL
            <input type="url" name="facebook_url" value="{{ old('facebook_url', $socialLinks?->facebook_url) }}" placeholder="https://www.facebook.com/your-page" maxlength="2048">
        </label>
        <label>Instagram URL
            <input type="url" name="instagram_url" value="{{ old('instagram_url', $socialLinks?->instagram_url) }}" placeholder="https://www.instagram.com/your-account" maxlength="2048">
        </label>
        <label>YouTube URL
            <input type="url" name="youtube_url" value="{{ old('youtube_url', $socialLinks?->youtube_url) }}" placeholder="https://www.youtube.com/@your-channel" maxlength="2048">
        </label>
        <label>WhatsApp URL
            <input type="url" name="whatsapp_url" value="{{ old('whatsapp_url', $socialLinks?->whatsapp_url) }}" placeholder="https://wa.me/8801XXXXXXXXX" maxlength="2048">
        </label>
    </div>
    <button class="btn" type="submit">Save Social Links</button>
</form>
@endsection
