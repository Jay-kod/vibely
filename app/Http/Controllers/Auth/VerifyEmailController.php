<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        if (! $request->user()->hasVerifiedEmail() && $request->user()->markEmailAsVerified()) {
            $request->user()->forceFill([
                'email_verification_code_hash' => null,
                'email_verification_code_expires_at' => null,
                'email_verification_code_sent_at' => null,
                'email_verification_code_attempts' => 0,
            ])->save();
            event(new Verified($request->user()));
        }

        $area = $request->user()->isAdmin() ? 'admin' : 'user';

        return redirect()->route($area.'.dashboard', ['verified' => 1]);
    }
}
