<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Payments\PaymentCallbackService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentCallbackController extends Controller
{
    public function __construct(private readonly PaymentCallbackService $callbacks)
    {
    }

    public function __invoke(Request $request, string $gateway): JsonResponse
    {
        $event = $this->callbacks->process($request, $gateway);
        return response()->json(['status' => 'accepted', 'event_id' => $event->gateway_event_id], 202);
    }
}
