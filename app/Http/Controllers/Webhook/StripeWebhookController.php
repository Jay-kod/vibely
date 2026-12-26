<?php

namespace App\Http\Controllers\Webhook;

use App\Exceptions\InvalidStripeSignatureException;
use App\Http\Controllers\Controller;
use App\Services\StripeClient;
use App\Services\StripeWebhookProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StripeWebhookController extends Controller
{
    public function handle(
        Request $request,
        StripeClient $stripe,
        StripeWebhookProcessor $processor
    ): JsonResponse {
        try {
            $event = $stripe->verifyWebhookSignature(
                $request->getContent(),
                $request->header('Stripe-Signature')
            );
        } catch (InvalidStripeSignatureException $exception) {
            return response()->json([
                'error' => $exception->getMessage(),
            ], 400);
        }

        $result = $processor->process($event);

        return response()->json($result);
    }
}
