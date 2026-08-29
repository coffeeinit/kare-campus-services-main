<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use App\Models\BookingCycle;
use App\Models\HostelAllocation;
use App\Models\HostelApplication;
use App\Models\StudentProfile;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Illuminate\View\View;

class HostelStudentWorkspaceController extends Controller
{
    public function index(Request $request): View
    {
        return $this->workspace($request, 'overview');
    }

    public function allocations(Request $request): View
    {
        return $this->workspace($request, 'allocations');
    }

    public function cycles(Request $request): View
    {
        return $this->workspace($request, 'cycles');
    }

    public function allocationShow(Request $request, HostelAllocation $allocation): View
    {
        $student = StudentProfile::query()->where('person_id', $request->user()->person_id)->firstOrFail();
        $allocation->load(['application.student.person', 'bed.room.hostel']);
        if ((int) $allocation->application?->student_id !== (int) $student->id) {
            throw new AccessDeniedHttpException('This allocation does not belong to the signed-in student.');
        }
        return view('hostel.student.allocation-show', compact('allocation'));
    }

    public function eligibility(Request $request): View
    {
        return $this->workspace($request, 'eligibility');
    }

    private function workspace(Request $request, string $section): View
    {
        $student = StudentProfile::query()->where('person_id', $request->user()->person_id)->firstOrFail();
        $applications = HostelApplication::query()->with(['bookingCycle', 'allocation.bed.room.hostel'])->where('student_id', $student->id)->latest('id')->get();
        return view('hostel.student.workspace', [
            'section' => $section,
            'student' => $student,
            'applications' => $applications,
            'allocations' => HostelAllocation::query()->with('bed.room.hostel')->whereHas('application', fn ($query) => $query->where('student_id', $student->id))->latest('id')->get(),
            'cycles' => BookingCycle::query()->hostel()->where('status', 'open')->orderBy('opens_at')->get(),
        ]);
    }
}
