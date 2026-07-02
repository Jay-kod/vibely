<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class UserManagementController extends Controller
{
    public function index(Request $request): Response
    {
        $query = User::where('role', 'user');

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return Inertia::render('Admin/Users', [
            'users' => $query->latest()->paginate(20),
            'filters' => $request->only('search'),
        ]);
    }

    public function show(User $user): Response
    {
        return Inertia::render('Admin/UserDetail', [
            'user' => $user->load(['cards', 'savedSongs']),
            'cardCount' => $user->cards()->count(),
        ]);
    }

    public function suspend(User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            abort(403, 'Cannot suspend admin accounts from here.');
        }

        $user->update(['is_suspended' => true]);

        return redirect()->back()->with('success', "User {$user->name} has been suspended.");
    }

    public function unsuspend(User $user): RedirectResponse
    {
        $user->update(['is_suspended' => false]);

        return redirect()->back()->with('success', "User {$user->name} has been unsuspended.");
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            abort(403, 'Cannot delete admin accounts from here.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted.');
    }

    public function resetPassword(User $user): RedirectResponse
    {
        $newPassword = Str::random(12);
        $user->update(['password' => bcrypt($newPassword)]);

        return redirect()->back()->with('success', "Password reset. Temporary password: {$newPassword}");
    }
}
