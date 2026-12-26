<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmailVerificationPromptController extends Controller
{
    /**
     * Display the email verification prompt.
     */
    public function __invoke(Request $request): RedirectResponse|Response
    {
        $area = $request->user()->isAdmin() ? 'admin' : 'user';

        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route($area.'.dashboard');
        }

        return Inertia::render('Auth/VerifyEmail', [
            'status' => session('status'),
            'area' => $area,
            'otpExpiresIn' => (int) config('auth.verification.otp_expire', 10),
            'verificationRetryAfter' => (int) session(
                'verification_retry_after',
                $request->user()->verificationCodeResendAvailableIn()
            ),
        ]);
    }
}
