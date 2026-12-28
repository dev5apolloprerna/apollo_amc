<?php

namespace App\Http\Controllers\Api\V1\Billing;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Billing\BillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /api/v1/webhooks/razorpay — authenticated by X-Razorpay-Signature (HMAC of the raw body),
 * never by JWT. Configure in Razorpay Dashboard → Webhooks with events:
 * payment.captured, order.paid, payment.failed.
 */
class RazorpayWebhookController extends Controller
{
    public function __invoke(Request $request, BillingService $billing): JsonResponse
    {
        $result = $billing->handleWebhook(
            $request->getContent(),
            (string) $request->header('X-Razorpay-Signature', ''),
            $request->header('X-Razorpay-Event-Id'),
        );

        return ApiResponse::ok(['result' => $result], 'Webhook processed.');
    }
}
