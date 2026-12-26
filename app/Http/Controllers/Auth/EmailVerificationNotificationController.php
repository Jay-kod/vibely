<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            $area = $request->user()->isAdmin() ? 'admin' : 'user';

            return redirect()->route($area.'.dashboard');
        }

        $retryAfter = $request->user()->verificationCodeResendAvailableIn();
        if ($retryAfter > 0) {
            return back()
                ->with('status', 'verification-code-cooldown')
                ->with('verification_retry_after', $retryAfter);
        }

        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (TransportExceptionInterface $exception) {
            report($exception);
            $request->user()->forceFill([
                'email_verification_code_hash' => null,
                'email_verification_code_expires_at' => null,
                'email_verification_code_sent_at' => null,
                'email_verification_code_attempts' => 0,
            ])->save();

            return back()
                ->with('status', 'verification-code-failed')
                ->with('verification_retry_after', 0);
        }

        return back()
            ->with('status', 'verification-code-sent')
            ->with('verification_retry_after', (int) config('auth.verification.otp_resend_cooldown', 30));
    }
}
