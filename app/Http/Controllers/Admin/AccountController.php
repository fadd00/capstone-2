<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function index()
    {
        $admins = User::role('admin')->latest()->get();

        return view('admin.akun.index', compact('admins'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        $user->assignRole('admin');

        return redirect()->route('admin.akun.index')->with('success', 'Akun administrator baru berhasil dibuat.');
    }

    public function resetPassword(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validateWithBag('resetPassword', [
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ]);

        $admin = User::role('admin')->findOrFail($id);
        $admin->update([
            'password' => $validated['password'],
        ]);
        $admin->revokeSessions($admin->id === $request->user()?->id ? $request->session()->getId() : null);

        return back()->with('success', 'Password administrator berhasil diperbarui.');
    }
}
