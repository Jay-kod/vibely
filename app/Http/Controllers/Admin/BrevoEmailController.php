<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Models\SystemSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class BrevoEmailController extends Controller
{
    public function index(): Response
    {
        $apiKey = ApiKey::where('service', 'brevo')->first();

        return Inertia::render('Admin/BrevoEmail', [
            'credential' => [
                'configured' => (bool) $apiKey?->api_key,
                'status' => $apiKey?->status ?? 'untested',
                'last_tested_at' => $apiKey?->last_tested_at?->toIso8601String(),
                'last_test_message' => $apiKey?->last_test_message,
                'last_test_message_id' => SystemSetting::get('brevo_last_test_message_id'),
            ],
            'settings' => [
                'enabled' => filter_var(SystemSetting::get('brevo_email_enabled', 'false'), FILTER_VALIDATE_BOOLEAN),
                'sender_name' => SystemSetting::get('brevo_sender_name', config('mail.from.name')),
                'sender_email' => SystemSetting::get('brevo_sender_email', config('mail.from.address')),
                'reply_to' => SystemSetting::get('brevo_reply_to', ''),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'api_key' => ['nullable', 'string', 'max:512'],
            'remove_api_key' => ['sometimes', 'boolean'],
            'sender_name' => ['required', 'string', 'max:100'],
            'sender_email' => ['required', 'email', 'max:254'],
            'reply_to' => ['nullable', 'email', 'max:254'],
            'enabled' => ['required', 'boolean'],
        ]);

        $apiKey = ApiKey::firstOrNew(['service' => 'brevo']);
        $removeApiKey = (bool) ($validated['remove_api_key'] ?? false);
        $newApiKey = trim($validated['api_key'] ?? '');
        $senderSettingsChanged = SystemSetting::get('brevo_sender_name', config('mail.from.name')) !== trim($validated['sender_name'])
            || SystemSetting::get('brevo_sender_email', config('mail.from.address')) !== trim($validated['sender_email'])
            || SystemSetting::get('brevo_reply_to', '') !== trim($validated['reply_to'] ?? '');

        if ($removeApiKey) {
            $apiKey->api_key = null;
        } elseif ($newApiKey !== '') {
            $apiKey->api_key = $newApiKey;
        }

        if ($removeApiKey || $newApiKey !== '' || $senderSettingsChanged) {
            $apiKey->status = 'untested';
            $apiKey->last_tested_at = null;
            $apiKey->last_test_message = null;
            SystemSetting::set('brevo_last_test_message_id', '');
        }

        $enabled = (bool) $validated['enabled'] && ! $removeApiKey;
        if ($enabled && ! $apiKey->api_key) {
            return back()->withErrors([
                'api_key' => 'Enter a Brevo API key before enabling Brevo email.',
            ]);
        }

        $apiKey->save();
        SystemSetting::set('brevo_email_enabled', $enabled ? 'true' : 'false');
        SystemSetting::set('brevo_sender_name', trim($validated['sender_name']));
        SystemSetting::set('brevo_sender_email', trim($validated['sender_email']));
        SystemSetting::set('brevo_reply_to', trim($validated['reply_to'] ?? ''));

        return back()->with('success', 'Brevo email settings saved.');
    }

    public function testConnection(): JsonResponse
    {
        $apiKey = ApiKey::where('service', 'brevo')->first();
        if (! $apiKey?->api_key) {
            return response()->json([
                'status' => 'error',
                'message' => 'Save a Brevo API key before testing the connection.',
            ], 422);
        }

        try {
            $response = Http::withHeaders(['api-key' => $apiKey->api_key])
                ->acceptJson()
                ->timeout(10)
                ->get('https://api.brevo.com/v3/account');
            $connected = $response->successful();
            $message = $connected
                ? 'Brevo API connection is working.'
                : 'Brevo rejected the API key (HTTP '.$response->status().').';
        } catch (ConnectionException) {
            $connected = false;
            $message = 'Could not connect to Brevo. Check the server connection and try again.';
        }

        $apiKey->update([
            'status' => $connected ? 'connected' : 'error',
            'last_tested_at' => now(),
            'last_test_message' => $message,
        ]);

        return response()->json([
            'status' => $connected ? 'connected' : 'error',
            'message' => $message,
        ]);
    }

    public function testSend(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'recipient' => ['required', 'email', 'max:254'],
        ]);

        $apiKey = ApiKey::where('service', 'brevo')->first();
        if (! $apiKey?->api_key) {
            return response()->json([
                'status' => 'error',
                'message' => 'Save a Brevo API key before sending a test email.',
            ], 422);
        }

        try {
            $sentMessage = Mail::mailer('brevo')->send(
                ['html' => 'emails.brevo-test', 'text' => 'emails.brevo-test-text'],
                ['recipient' => $validated['recipient']],
                function (Message $message) use ($validated): void {
                    $message->to($validated['recipient'])
                        ->subject('A test email from Vibely');
                }
            );
            if (! $sentMessage) {
                throw new TransportException('The mailer did not submit the test email to Brevo.');
            }
        } catch (TransportExceptionInterface $exception) {
            $message = 'Brevo could not send the test email. '.$exception->getMessage();
            SystemSetting::set('brevo_last_test_message_id', '');
            $apiKey->update([
                'status' => 'error',
                'last_tested_at' => now(),
                'last_test_message' => $message,
            ]);

            return response()->json([
                'status' => 'error',
                'message' => $message,
            ], 502);
        }

        $messageId = $sentMessage->getMessageId();
        $resultMessage = 'Brevo accepted the test email. This confirms API acceptance, not inbox delivery. Check spam and Brevo Transactional > Email logs if it does not arrive.';
        if ($messageId) {
            $resultMessage .= ' Message ID: '.$messageId;
        }

        SystemSetting::set('brevo_last_test_message_id', $messageId ?? '');
        $apiKey->update([
            'status' => 'connected',
            'last_tested_at' => now(),
            'last_test_message' => $resultMessage,
        ]);

        return response()->json([
            'status' => 'sent',
            'message' => $resultMessage,
            'message_id' => $messageId,
        ]);
    }

    public function testDeliveryStatus(): JsonResponse
    {
        $apiKey = ApiKey::where('service', 'brevo')->first();
        $messageId = SystemSetting::get('brevo_last_test_message_id');

        if (! $apiKey?->api_key || ! $messageId) {
            return response()->json([
                'status' => 'error',
                'message' => 'Send a test email first so Brevo can look up its delivery events.',
            ], 422);
        }

        try {
            $response = Http::withHeaders(['api-key' => $apiKey->api_key])
                ->acceptJson()
                ->timeout(10)
                ->get('https://api.brevo.com/v3/smtp/statistics/events', [
                    'messageId' => $messageId,
                    'limit' => 20,
                ]);
        } catch (ConnectionException) {
            return response()->json([
                'status' => 'error',
                'message' => 'Could not connect to Brevo to check delivery status.',
            ], 502);
        }

        if (! $response->successful()) {
            $detail = $response->json('message');

            return response()->json([
                'status' => 'error',
                'message' => is_string($detail)
                    ? 'Brevo could not check delivery status: '.mb_substr($detail, 0, 240)
                    : 'Brevo could not check delivery status (HTTP '.$response->status().').',
            ], 502);
        }

        $events = collect($response->json('events', []))
            ->filter(fn ($event) => is_array($event) && isset($event['event']))
            ->sortByDesc('date')
            ->values();
        $event = $events->first();

        if (! $event) {
            return response()->json([
                'status' => 'pending',
                'message' => 'Brevo has not recorded a delivery event yet. Wait a little, then check again.',
            ]);
        }

        $status = $event['event'];
        $reason = is_string($event['reason'] ?? null) ? $event['reason'] : null;
        $message = match ($status) {
            'delivered' => 'Gmail’s mail server accepted the email. Check Spam, All Mail, and Gmail filters; server acceptance does not guarantee inbox placement.',
            'hardBounces' => 'The recipient mail server rejected the address permanently.',
            'softBounces', 'deferred' => 'Delivery was delayed or temporarily rejected. Brevo may retry.',
            'blocked' => 'Brevo blocked delivery to this recipient.',
            'spam' => 'Brevo recorded a spam-related event for this email.',
            'requests' => 'Brevo recorded the send request but has no delivery confirmation yet.',
            default => 'Brevo recorded the event: '.$status.'.',
        };

        if ($reason) {
            $message .= ' Reason: '.mb_substr($reason, 0, 240);
        }

        return response()->json([
            'status' => $status,
            'message' => $message,
            'event' => $status,
            'date' => $event['date'] ?? null,
        ]);
    }
}
