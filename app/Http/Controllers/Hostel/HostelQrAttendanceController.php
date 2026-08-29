<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use App\Models\HostelAttendance;
use App\Models\StudentProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HostelQrAttendanceController extends Controller
{
    public function index(): View
    {
        return view('hostel.attendance.qr', ['students' => StudentProfile::query()->where('status', 'active')->with('person')->orderBy('register_number')->limit(500)->get(), 'date' => today()->toDateString()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['student_id' => ['required', 'integer', 'exists:student_profiles,id'], 'attendance_date' => ['required', 'date'], 'token' => ['required', 'string', 'size:64']]);
        $expected = hash_hmac('sha256', $data['student_id'].'|'.$data['attendance_date'], (string) config('app.key'));
        abort_unless(hash_equals($expected, $data['token']), 422, 'Invalid QR attendance token.');
        HostelAttendance::updateOrCreate(['student_id' => $data['student_id'], 'attendance_date' => $data['attendance_date']], ['status' => 'present', 'source' => 'qr', 'recorded_by' => $request->user()->id]);
        return back()->with('status', 'QR attendance recorded.');
    }

    public function token(int $studentId, string $date): string
    {
        return hash_hmac('sha256', $studentId.'|'.$date, (string) config('app.key'));
    }
}
