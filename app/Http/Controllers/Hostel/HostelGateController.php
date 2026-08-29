<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use App\Models\HostelGateAccessLog;
use App\Models\HostelLeaveRequest;
use App\Models\HostelPermissionRequest;
use App\Models\StudentProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HostelGateController extends Controller
{
    public function index(): View
    {
        return view('hostel.gate.index', ['logs' => HostelGateAccessLog::query()->with('student.person')->latest('scanned_at')->paginate(30)]);
    }

    public function scan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:student_profiles,id'],
            'direction' => ['required', 'in:in,out'],
            'token' => ['nullable', 'string', 'size:64'],
            'source' => ['nullable', 'in:manual,qr'],
        ]);
        $student = StudentProfile::query()->findOrFail($data['student_id']);
        $now = now();
        $approvedLeave = HostelLeaveRequest::query()->where('student_id', $student->id)->where('status', 'approved')->where('starts_at', '<=', $now)->where('ends_at', '>=', $now)->exists();
        $approvedPermission = HostelPermissionRequest::query()->where('student_id', $student->id)->where('status', 'approved')->where('from_at', '<=', $now)->where('to_at', '>=', $now)->exists();
        $tokenValid = $data['token'] === null || hash_equals(hash_hmac('sha256', $student->id.'|'.$now->toDateString(), (string) config('app.key')), $data['token']);
        $allowed = $tokenValid && ($approvedLeave || $approvedPermission);
        $reason = $allowed ? 'Approved Hostel leave or permission window.' : ($tokenValid ? 'No approved leave or permission is active.' : 'Invalid gate QR token.');

        DB::transaction(function () use ($data, $student, $request, $allowed, $reason): void {
            HostelGateAccessLog::create([
                'student_id' => $student->id,
                'recorded_by' => $request->user()->id,
                'direction' => $data['direction'],
                'decision' => $allowed ? 'allowed' : 'denied',
                'source' => $data['source'] ?? ($data['token'] === null ? 'manual' : 'qr'),
                'token_hash' => $data['token'] ? hash('sha256', $data['token']) : null,
                'reason' => $reason,
                'scanned_at' => now(),
            ]);
        });
        return back()->with($allowed ? 'status' : 'error', $allowed ? 'Gate access allowed.' : 'Gate access denied: '.$reason);
    }

    public function token(int $studentId, string $date): string
    {
        return hash_hmac('sha256', $studentId.'|'.$date, (string) config('app.key'));
    }
}
