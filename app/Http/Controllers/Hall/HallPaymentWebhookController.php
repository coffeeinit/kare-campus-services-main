<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hall;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class HallPaymentWebhookController extends Controller
{
    public function handle(string $gateway): JsonResponse
    {
        // Free-booking model: external gateway webhooks are disabled by design.
        // Acknowledge receipt without mutating any booking.
        return response()->json(['status' => 'ignored', 'gateway' => $gateway, 'reason' => 'Hall bookings are free; gateway webhooks are disabled.']);
    }
}
