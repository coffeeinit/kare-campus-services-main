<?php

declare(strict_types=1);

namespace App\Http\Controllers\Transport;

use App\Http\Controllers\Controller;
use App\Models\StudentProfile;
use App\Models\TransportApplication;
use App\Models\TransportOfflinePayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TransportOfflinePaymentController extends Controller
{
    public function index(Request $request): View
    {
        $payments = TransportOfflinePayment::query()->with(['student.person', 'application.route', 'application.stop', 'reviewedBy'])->when(! $request->user()->can('transport.payments.reconcile'), fn ($query) => $query->where('student_id', StudentProfile::query()->where('person_id', $request->user()->person_id)->value('id')))->latest('id')->paginate(30)->withQueryString();
        return view('transport.payments.offline', compact('payments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $student = StudentProfile::query()->where('person_id', $request->user()->person_id)->firstOrFail();
        $data = $request->validate(['application_id' => ['required', 'integer', 'exists:transport_applications,id'], 'amount' => ['required', 'numeric', 'min:0.01'], 'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120']]);
        $application = TransportApplication::query()->whereKey($data['application_id'])->where('student_id', $student->id)->whereIn('status', ['submitted', 'approved'])->firstOrFail();
        $path = isset($data['proof']) ? $data['proof']->store('transport/offline-payments/'.$student->id, 'private') : null;
        TransportOfflinePayment::create(['application_id' => $application->id, 'student_id' => $student->id, 'amount' => $data['amount'], 'reference' => 'TRN-OFF-'.Str::upper(Str::random(12)), 'proof_path' => $path, 'status' => 'pending']);
        return back()->with('status', 'Transport offline payment submitted for review.');
    }

    public function approve(Request $request, TransportOfflinePayment $payment): RedirectResponse
    {
        $payment->update(['status' => 'approved', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'rejection_reason' => null]);
        return back()->with('status', 'Transport offline payment approved.');
    }

    public function reject(Request $request, TransportOfflinePayment $payment): RedirectResponse
    {
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'max:500']]);
        $payment->update(['status' => 'rejected', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'rejection_reason' => $data['rejection_reason']]);
        return back()->with('status', 'Transport offline payment rejected.');
    }
}
