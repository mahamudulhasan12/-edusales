<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('store.profile', ['user' => $request->user()]);
    }

    public function edit(Request $request): View
    {
        return view('store.profile-edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $email = trim((string) $request->input('email', ''));
        $phone = trim((string) $request->input('phone', ''));
        $phone = preg_replace('/[\s()-]/', '', $phone) ?? $phone;

        $request->merge([
            'email' => $email === '' ? null : $email,
            'phone' => $phone === '' ? null : $phone,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'required_without:phone', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:20', 'regex:/^\+?[0-9]{7,19}$/', Rule::unique('users', 'phone')->ignore($user)],
            'address' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'email.required_without' => 'Provide at least one email or phone number.',
            'phone.required_without' => 'Provide at least one email or phone number.',
            'phone.regex' => 'Enter a valid phone number.',
        ]);

        $user->update($validated);

        return redirect()->route('profile')->with('success', 'Profile updated successfully.');
    }

    public function updatePhoto(Request $request): RedirectResponse
    {
        $request->validate([
            'profile_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();
        $previousImage = $user->profile_image;
        $path = $request->file('profile_image')->store('profile-images/'.$user->id, 'public');

        if ($path === false) {
            throw new RuntimeException('Unable to store the profile image.');
        }

        $user->update(['profile_image' => $path]);

        if ($previousImage && Storage::disk('public')->exists($previousImage) && ! Storage::disk('public')->delete($previousImage)) {
            throw new RuntimeException('Unable to remove the previous profile image.');
        }

        return redirect()->route('profile')->with('success', 'Profile image updated successfully.');
    }
}
