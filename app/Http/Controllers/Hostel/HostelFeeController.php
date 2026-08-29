<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use App\Models\FeeDue;
use App\Models\StudentProfile;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HostelFeeController extends Controller
{
    public function updateStatus(Request $request, FeeDue $due): \Illuminate\Http\RedirectResponse
    {
        abort_unless(in_array(strtolower((string) $due->source_type), ['hostel'], true), 404);
        $data = $request->validate(['status' => ['required', 'in:due,partial,paid'], 'amount_paid' => ['required', 'numeric', 'min:0', 'lte:'.$due->amount_due]]);
        $status = $data['status'];
        if ((float) $data['amount_paid'] >= (float) $due->amount_due) {
            $status = 'paid';
        } elseif ((float) $data['amount_paid'] > 0 && $status === 'paid') {
            $status = 'partial';
        }
        $due->update(['amount_paid' => $data['amount_paid'], 'status' => $status]);
        return back()->with('status', 'Hostel fee status updated.');
    }

    public function index(Request $request): View
    {
        $dues = \DB::table('fee_dues')
            ->join('student_profiles', 'student_profiles.id', '=', 'fee_dues.student_id')
            ->join('persons', 'persons.id', '=', 'student_profiles.person_id')
            ->where(function ($query): void { $query->where('fee_dues.source_type', 'hostel')->orWhere('fee_dues.source_type', 'Hostel'); })
            ->when($request->string('status')->trim()->isNotEmpty(), fn ($query) => $query->where('fee_dues.status', $request->string('status')->toString()))
            ->select('fee_dues.*', 'student_profiles.register_number', 'persons.first_name', 'persons.last_name')
            ->orderByDesc('fee_dues.id')
            ->paginate(25)
            ->withQueryString();

        return view('hostel.fees.index', compact('dues'));
    }
}
