<?php

namespace App\Http\Controllers;

use App\Mail\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        Mail::to(config('contact.email'))->send(new ContactMessage(
            name: $validated['name'],
            email: $validated['email'],
            body: $validated['message'],
        ));

        return redirect()->route('page', 'contact')->with('success', 'Thanks for contacting edusales. Your message has been sent.');
    }
}
