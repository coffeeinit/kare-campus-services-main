<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use App\Models\StudentProfile;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HostelStudentController extends Controller
{
    public function index(Request $request): View
    {
        $students = StudentProfile::query()
            ->with(['person', 'hostelApplications' => fn ($query) => $query->latest('id')->limit(1)])
            ->when($request->string('q')->trim()->isNotEmpty(), function ($query) use ($request): void {
                $term = $request->string('q')->trim()->toString();
                $query->where(function ($studentQuery) use ($term): void {
                    $studentQuery->where('register_number', 'like', "%{$term}%")
                        ->orWhere('admission_number', 'like', "%{$term}%")
                        ->orWhereHas('person', function ($personQuery) use ($term): void {
                            $personQuery->where('first_name', 'like', "%{$term}%")
                                ->orWhere('last_name', 'like', "%{$term}%")
                                ->orWhere('email', 'like', "%{$term}%");
                        });
                });
            })
            ->when($request->string('status')->trim()->isNotEmpty(), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->string('service_status')->trim()->isNotEmpty(), function ($query) use ($request): void {
                $serviceStatus = $request->string('service_status')->toString();
                $query->whereHas('hostelApplications', fn ($applicationQuery) => $applicationQuery->where('status', $serviceStatus));
            })
            ->orderBy('register_number')
            ->paginate(25)
            ->withQueryString();

        return view('hostel.students.index', [
            'students' => $students,
            'filters' => $request->only(['q', 'status', 'service_status']),
        ]);
    }

    public function show(StudentProfile $student): View
    {
        $student->load([
            'person',
            'institution',
            'hostelApplications.bookingCycle.academicPeriod',
            'hostelApplications.allocation.bed.room.hostel',
        ]);

        return view('hostel.students.show', compact('student'));
    }
}
