<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use App\Models\Hostel;
use App\Models\HostelPermissionRequest;
use App\Models\HostelStaffAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HostelPermissionController extends Controller
{
    public function studentIndex(Request $request): View
    {
        $student = $request->user()->studentProfile;
        return view('hostel/permissions/student', ['requests' => HostelPermissionRequest::query()->where('student_id', $student?->id)->latest('id')->paginate(20)]);
    }

    public function studentStore(Request $request): RedirectResponse
    {
        $student = $request->user()->studentProfile;
        abort_unless($student !== null, 403, 'A student profile is required.');
        $data = $request->validate(['from_at' => ['required', 'date', 'after_or_equal:now'], 'to_at' => ['required', 'date', 'after:from_at'], 'permission_type' => ['required', 'string', 'max:50'], 'reason' => ['required', 'string', 'max:2000']]);
        HostelPermissionRequest::create($data + ['student_id' => $student->id, 'status' => 'submitted']);
        return back()->with('status', 'Permission request submitted.');
    }

    public function staffIndex(): View
    {
        return view('hostel/permissions/staff', ['requests' => HostelPermissionRequest::query()->with('student.person')->where('status', 'submitted')->latest('id')->paginate(25), 'assignments' => HostelStaffAssignment::query()->with(['hostel', 'staff'])->where('is_active', true)->latest('id')->paginate(15, ['*'], 'assignments_page'), 'hostels' => Hostel::query()->where('is_active', true)->orderBy('name')->get()]);
    }

    public function approve(Request $request, HostelPermissionRequest $permissionRequest): RedirectResponse
    {
        $permissionRequest->update(['status' => 'approved', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
        return back()->with('status', 'Permission request approved.');
    }

    public function reject(Request $request, HostelPermissionRequest $permissionRequest): RedirectResponse
    {
        $permissionRequest->update(['status' => 'rejected', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
        return back()->with('status', 'Permission request rejected.');
    }

    public function assignStaff(Request $request): RedirectResponse
    {
        $data = $request->validate(['hostel_id' => ['required', 'integer', 'exists:hostels,id'], 'staff_id' => ['required', 'integer', 'exists:users,id'], 'assignment_type' => ['required', 'string', 'max:50'], 'room_scope' => ['nullable', 'string', 'max:4000'], 'starts_on' => ['required', 'date'], 'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on']]);
        HostelStaffAssignment::create($data + ['is_active' => true]);
        return back()->with('status', 'Hostel staff assignment created.');
    }
}
