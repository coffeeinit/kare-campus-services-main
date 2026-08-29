<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use App\Models\HostelAttendance;
use App\Models\HostelLeaveRequest;
use App\Models\StudentProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HostelOperationsController extends Controller
{
    public function leaveIndex(Request $request): View
    {
        $requests = HostelLeaveRequest::query()
            ->with(['student.person', 'reviewer'])
            ->when($request->user()?->can('leave.approve') !== true && $request->user()?->person_id, fn ($query, $personId) => $query->whereHas('student', fn ($studentQuery) => $studentQuery->where('person_id', $personId)))
            ->latest('id')->paginate(20)->withQueryString();
        return view('hostel.leave.index', compact('requests'));
    }

    public function leaveCreate(): View
    {
        return view('hostel.leave.create');
    }

    public function leaveStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'leave_type' => ['required', 'string', 'max:50'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);
        $student = StudentProfile::query()->where('person_id', $request->user()->person_id)->firstOrFail();
        HostelLeaveRequest::create($data + ['student_id' => $student->id, 'status' => 'submitted']);
        return to_route('student.hostel.leave.index')->with('status', 'Leave request submitted.');
    }

    public function leaveCancel(Request $request, HostelLeaveRequest $leaveRequest): RedirectResponse
    {
        $student = StudentProfile::query()->where('person_id', $request->user()->person_id)->firstOrFail();
        abort_unless((int) $leaveRequest->student_id === (int) $student->id && $leaveRequest->status === 'submitted', 403, 'This leave request cannot be cancelled.');
        $leaveRequest->update(['status' => 'cancelled']);
        return back()->with('status', 'Leave request cancelled.');
    }

    public function leaveApprove(Request $request, HostelLeaveRequest $leaveRequest): RedirectResponse
    {
        $leaveRequest->update(['status' => 'approved', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'review_notes' => $request->string('review_notes')->trim()->toString() ?: null]);
        return back()->with('status', 'Leave request approved.');
    }

    public function leaveReject(Request $request, HostelLeaveRequest $leaveRequest): RedirectResponse
    {
        $leaveRequest->update(['status' => 'rejected', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'review_notes' => $request->string('review_notes')->trim()->toString() ?: 'Leave request rejected.']);
        return back()->with('status', 'Leave request rejected.');
    }

    public function attendanceIndex(Request $request): View
    {
        $attendance = HostelAttendance::query()->with(['student.person', 'allocation.bed.room'])->when($request->date('date'), fn ($query, $date) => $query->whereDate('attendance_date', $date))->latest('attendance_date')->paginate(40)->withQueryString();
        $students = StudentProfile::query()->where('status', 'active')->with('person')->orderBy('register_number')->limit(500)->get();
        return view('hostel.attendance.index', compact('attendance', 'students'));
    }

    public function attendanceStore(Request $request): RedirectResponse
    {
        $data = $request->validate(['student_id' => ['required', 'integer', 'exists:student_profiles,id'], 'attendance_date' => ['required', 'date'], 'status' => ['required', 'in:present,absent,late,excused']]);
        HostelAttendance::updateOrCreate(['student_id' => $data['student_id'], 'attendance_date' => $data['attendance_date']], $data + ['recorded_by' => $request->user()->id, 'source' => 'staff']);
        return back()->with('status', 'Hostel attendance saved.');
    }
}
