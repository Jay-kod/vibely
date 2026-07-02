<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminAccountController extends Controller
{
    public function index(): Response
    {
        $admins = User::whereIn('role', ['admin', 'super_admin'])->get();

        return Inertia::render('Admin/AdminAccounts', [
            'admins' => $admins,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|in:admin',
        ]);

        User::create([
            ...$validated,
            'password' => bcrypt($validated['password']),
            'email_verified_at' => now(),
            'plan' => 'premium',
        ]);

        return redirect()->back()->with('success', 'Admin account created.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if ($user->isSuperAdmin()) {
            abort(403, 'Cannot modify the Super Admin account.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
        ]);

        $user->update($validated);

        return redirect()->back()->with('success', 'Admin account updated.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->isSuperAdmin()) {
            abort(403, 'Cannot delete the Super Admin account.');
        }

        $user->delete();

        return redirect()->back()->with('success', 'Admin account deleted.');
    }
}
