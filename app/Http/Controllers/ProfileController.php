<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        $page = $request->routeIs('admin.profile.edit')
            ? 'Admin/Profile/Edit'
            : 'Profile/Edit';

        return Inertia::render($page, [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
            'verificationRetryAfter' => (int) session(
                'verification_retry_after',
                $request->user()->verificationCodeResendAvailableIn()
            ),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
            $request->user()->email_verification_code_hash = null;
            $request->user()->email_verification_code_expires_at = null;
            $request->user()->email_verification_code_sent_at = null;
            $request->user()->email_verification_code_attempts = 0;
        }

        // Handle phone update
        if ($request->has('phone')) {
            $newPhone = $request->input('phone');
            if ($request->user()->phone !== $newPhone) {
                $request->user()->phone = $newPhone;
                $request->user()->phone_verified_at = null;
            }
        }

        $request->user()->save();

        if ($request->routeIs('admin.profile.update')) {
            return Redirect::route('admin.profile.edit');
        }

        if ($request->routeIs('user.profile.update')) {
            return Redirect::route('user.profile.edit');
        }

        return Redirect::route('user.profile.edit');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /**
     * Suspend the user's account while retaining their account data.
     */
    public function deactivate(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $request->user()->forceFill(['is_suspended' => true])->save();

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::route('user.login')->with(
            'status',
            'Your account has been deactivated. Your account details and content remain stored while it is suspended.'
        );
    }
}
