<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\FeeDue;
use App\Models\PaymentEvent;
use App\Models\PaymentIntent;
use Illuminate\View\View;

class FeesDashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('finance.dashboard', [
            'dueTotal' => (float) FeeDue::query()->whereIn('status', ['due', 'partially_paid'])->sum('amount_due'),
            'paidTotal' => (float) FeeDue::query()->sum('amount_paid'),
            'pendingEvents' => PaymentEvent::query()->whereIn('status', ['pending', 'manual_review', 'failed'])->count(),
            'completedPayments' => PaymentIntent::query()->whereIn('status', ['paid', 'success', 'completed'])->count(),
            'sourceTotals' => FeeDue::query()->selectRaw('source_type, count(*) as dues_count, sum(amount_due) as amount_due, sum(amount_paid) as amount_paid')->groupBy('source_type')->orderBy('source_type')->get(),
        ]);
    }
}
