<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\StudentProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HostelLifecycleController extends Controller
{
    public function studentEdit(StudentProfile $student): View
    {
        return view('hostel/students/edit', ['student' => $student->load('person')]);
    }

    public function studentUpdate(Request $request, StudentProfile $student): RedirectResponse
    {
        $data = $request->validate(['first_name' => ['required', 'string', 'max:120'], 'last_name' => ['nullable', 'string', 'max:120'], 'email' => ['nullable', 'email', 'max:180'], 'mobile' => ['nullable', 'string', 'max:30'], 'gender' => ['nullable', 'string', 'max:30']]);
        $student->person()->update(collect($data)->only(['first_name', 'last_name', 'email', 'mobile', 'gender'])->all());
        return back()->with('status', 'Student details updated.');
    }

    public function hostels(): View
    {
        return view('hostel/master/close', ['hostels' => Hostel::query()->withCount(['rooms'])->where('is_active', true)->orderBy('name')->get()]);
    }

    public function close(Request $request, Hostel $hostel): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        DB::transaction(function () use ($hostel, $data): void {
            $hostel->update(['is_active' => false]);
            HostelAllocation::query()->whereHas('bed.room', fn ($q) => $q->where('hostel_id', $hostel->id))->where('status', 'active')->update(['status' => 'released', 'ends_at' => now()]);
        });
        return back()->with('status', 'Hostel closed and active allocations released: '.$data['reason']);
    }
}
