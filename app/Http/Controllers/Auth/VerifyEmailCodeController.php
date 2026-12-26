<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VerifyEmailCodeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);
        $maxAttempts = (int) config('auth.verification.otp_max_attempts', 5);

        $result = DB::transaction(function () use ($request, $validated, $maxAttempts): string {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->getKey());

            if ($user->hasVerifiedEmail()) {
                return 'already-verified';
            }

            if ($user->email_verification_code_attempts >= $maxAttempts) {
                return 'locked';
            }

            if (
                ! $user->email_verification_code_hash
                || ! $user->email_verification_code_expires_at
                || ! $user->email_verification_code_expires_at->isFuture()
            ) {
                return 'expired';
            }

            $submittedHash = hash_hmac('sha256', $validated['code'], (string) config('app.key'));
            if (! hash_equals($user->email_verification_code_hash, $submittedHash)) {
                $user->increment('email_verification_code_attempts');

                return $user->email_verification_code_attempts >= $maxAttempts ? 'locked' : 'invalid';
            }

            $user->forceFill([
                'email_verification_code_hash' => null,
                'email_verification_code_expires_at' => null,
                'email_verification_code_sent_at' => null,
                'email_verification_code_attempts' => 0,
            ])->save();
            $user->markEmailAsVerified();

            return 'verified';
        });

        if ($result === 'invalid' || $result === 'expired' || $result === 'locked') {
            $message = match ($result) {
                'expired' => 'This code has expired. Request a new verification code.',
                'locked' => 'Too many incorrect attempts. Request a new verification code.',
                default => 'That verification code is incorrect.',
            };

            throw ValidationException::withMessages(['code' => $message]);
        }

        if ($result === 'verified') {
            event(new Verified($request->user()->fresh()));
        }

        $area = $request->user()->isAdmin() ? 'admin' : 'user';

        return redirect()->route($area.'.dashboard', ['verified' => 1]);
    }
}
