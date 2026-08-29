<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use App\Models\HostelOfflinePayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HostelOfflinePaymentController extends Controller
{
    public function index(): View
    {
        return view('hostel/payments/offline', ['payments' => HostelOfflinePayment::query()->with('student.person')->latest('id')->paginate(25)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['student_id' => ['required', 'integer', 'exists:student_profiles,id'], 'fee_due_id' => ['nullable', 'integer'], 'amount' => ['required', 'numeric', 'min:0.01'], 'method' => ['required', 'string', 'max:40'], 'remarks' => ['nullable', 'string', 'max:2000']]);
        HostelOfflinePayment::create($data + ['reference' => 'HOF-'.strtoupper(Str::random(14)), 'status' => 'submitted']);
        return back()->with('status', 'Offline payment submitted for review.');
    }

    public function approve(Request $request, HostelOfflinePayment $payment): RedirectResponse
    {
        $payment->update(['status' => 'approved', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
        return back()->with('status', 'Offline payment approved.');
    }

    public function reject(Request $request, HostelOfflinePayment $payment): RedirectResponse
    {
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'max:2000']]);
        $payment->update(['status' => 'rejected', 'rejection_reason' => $data['rejection_reason'], 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
        return back()->with('status', 'Offline payment rejected with an audit reason.');
    }
}
