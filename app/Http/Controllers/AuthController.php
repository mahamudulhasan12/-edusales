<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAuthenticatedUser();
        }

        return view('auth.login');
    }

    public function showAdminLogin(): View|RedirectResponse
    {
        if (Auth::user()?->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.admin-login');
    }

    public function login(Request $request): RedirectResponse
    {
        return $this->loginAsRole($request, 'customer');
    }

    public function adminLogin(Request $request): RedirectResponse
    {
        return $this->loginAsRole($request, 'admin');
    }

    private function loginAsRole(Request $request, string $role): RedirectResponse
    {
        $identifierField = $role === 'admin' ? 'email' : 'contact';
        if ($role === 'admin') {
            $credentials = $request->validate([
                'email' => ['required', 'email'],
                'password' => ['required'],
            ]);
        } else {
            $contact = trim((string) $request->input('contact'));
            $isEmail = filter_var($contact, FILTER_VALIDATE_EMAIL) !== false;
            if (! $isEmail) {
                $contact = $this->normalizePhoneContact($contact);
            }
            $request->merge(['contact' => $contact]);

            $validated = $request->validate([
                'contact' => $isEmail
                    ? ['required', 'email', 'max:255']
                    : ['required', 'string', 'max:20', 'regex:/^\+?[0-9]{7,19}$/'],
                'password' => ['required'],
            ], [
                'contact.regex' => 'Enter a valid email address or phone number.',
            ]);
            $credentials = [
                $isEmail ? 'email' : 'phone' => $validated['contact'],
                'password' => $validated['password'],
            ];
        }

        if (Auth::attempt([...$credentials, 'role' => $role], $request->boolean('remember'))) {
            $user = Auth::user();
            if (! $user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([$identifierField => 'This account has been disabled.'])->onlyInput($identifierField);
            }

            if ($role === 'customer') {
                $this->attachSessionCartToUser($this->cartSessionId($request), $user);
            }
            $request->session()->regenerate();

            return redirect()->intended($role === 'admin' ? route('admin.dashboard') : route('profile'));
        }

        return back()->withErrors([$identifierField => 'Invalid email or password.'])->onlyInput($identifierField);
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAuthenticatedUser();
        }

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $contact = trim((string) $request->input('contact'));
        $isEmail = filter_var($contact, FILTER_VALIDATE_EMAIL) !== false;
        if (! $isEmail) {
            $contact = $this->normalizePhoneContact($contact);
        }
        $request->merge(['contact' => $contact]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'contact' => $isEmail
                ? ['required', 'email', 'max:255', Rule::unique('users', 'email')]
                : ['required', 'string', 'max:20', 'regex:/^\+?[0-9]{7,19}$/', Rule::unique('users', 'phone')],
            'password' => ['required', 'min:6', 'confirmed'],
        ], [
            'contact.regex' => 'Enter a valid email address or phone number.',
        ]);
        $cartSessionId = $this->cartSessionId($request);
        $user = User::create([
            'name' => $validated['name'],
            'email' => $isEmail ? $validated['contact'] : null,
            'phone' => $isEmail ? null : $validated['contact'],
            'password' => Hash::make($validated['password']),
            'role' => 'customer',
        ]);
        Auth::login($user);
        $this->attachSessionCartToUser($cartSessionId, $user);
        $request->session()->regenerate();

        return redirect()->intended(route('profile'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function attachSessionCartToUser(string $sessionId, User $user): void
    {
        DB::transaction(function () use ($sessionId, $user): void {
            $sessionItems = CartItem::query()->where('session_id', $sessionId)->lockForUpdate()->get();

            foreach ($sessionItems as $sessionItem) {
                $userItem = CartItem::query()
                    ->where('user_id', $user->id)
                    ->where('product_id', $sessionItem->product_id)
                    ->lockForUpdate()
                    ->first();

                if ($userItem) {
                    $userItem->increment('quantity', $sessionItem->quantity);
                    $sessionItem->delete();

                    continue;
                }

                $sessionItem->update(['user_id' => $user->id, 'session_id' => null]);
            }
        });
    }

    private function cartSessionId(Request $request): string
    {
        $sessionId = $request->session()->get('cart_session_id');

        if (! is_string($sessionId)) {
            $sessionId = $request->session()->getId();
            $request->session()->put('cart_session_id', $sessionId);
        }

        return $sessionId;
    }

    private function normalizePhoneContact(string $contact): string
    {
        return preg_replace('/[\s()-]/', '', $contact) ?? $contact;
    }

    private function redirectAuthenticatedUser(): RedirectResponse
    {
        return Auth::user()?->role === 'admin'
            ? redirect()->route('admin.dashboard')
            : redirect()->route('profile');
    }
}
