<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\HostelConcession;
use App\Models\HostelConcessionType;
use App\Models\StudentProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HostelConcessionController extends Controller
{
    public function index(Request $request): View
    {
        return view('hostel.concessions.index', [
            'concessions' => HostelConcession::query()->with(['student.person', 'concessionType', 'academicPeriod'])->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))->latest('id')->paginate(25)->withQueryString(),
            'types' => HostelConcessionType::query()->where('is_active', true)->orderBy('name')->get(),
            'periods' => AcademicPeriod::query()->orderByDesc('starts_on')->get(),
        ]);
    }

    public function storeType(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:60'], 'name' => ['required', 'string', 'max:180'], 'description' => ['nullable', 'string', 'max:2000']]);
        HostelConcessionType::query()->create($data + ['is_active' => true]);
        return back()->with('status', 'Hostel concession type created.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'register_number' => ['required', 'string', 'max:80'],
            'concession_type_id' => ['required', 'integer', 'exists:hostel_concession_types,id'],
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'comments' => ['nullable', 'string', 'max:4000'],
        ]);
        $student = StudentProfile::query()->where('register_number', $data['register_number'])->firstOrFail();
        HostelConcession::query()->create([
            'student_id' => $student->id,
            'concession_type_id' => $data['concession_type_id'],
            'academic_period_id' => $data['academic_period_id'],
            'amount' => $data['amount'],
            'comments' => $data['comments'] ?? null,
            'service_type' => 'hostel',
            'status' => 'approved',
            'created_by' => $request->user()->id,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);
        return back()->with('status', 'Hostel concession recorded.');
    }

    public function approve(Request $request, HostelConcession $concession): RedirectResponse
    {
        $concession->update(['status' => 'approved', 'approved_by' => $request->user()->id, 'approved_at' => now()]);
        return back()->with('status', 'Hostel concession approved.');
    }

    public function reject(HostelConcession $concession): RedirectResponse
    {
        $concession->update(['status' => 'rejected', 'approved_by' => null, 'approved_at' => null]);
        return back()->with('status', 'Hostel concession rejected.');
    }
}
