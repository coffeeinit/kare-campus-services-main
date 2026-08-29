<?php

declare(strict_types=1);

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\Institution;
use App\Models\Person;
use App\Models\Programme;
use Spatie\Permission\Models\Role;
use App\Models\StaffIdentity;
use App\Models\StaffProfile;
use App\Models\StudentIdentity;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Identity\IdentityAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class IdentityAdministrationController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()->with(['person', 'studentIdentity.studentProfile', 'staffIdentity'])->when($request->filled('type'), function ($query) use ($request): void {
            if ($request->string('type')->toString() === 'student') $query->whereHas('studentIdentity');
            if ($request->string('type')->toString() === 'staff') $query->whereHas('staffIdentity');
        })->latest('users.id')->paginate(30)->withQueryString();
        return view('administration/identities/index', compact('users'));
    }

    public function createStudent(): View
    {
        return view('administration/identities/student-create', ['institutions' => Institution::query()->orderBy('name')->get(), 'programmes' => Programme::query()->orderBy('name')->get()]);
    }

    public function createStaff(): View
    {
        return view('administration/identities/staff-create', ['institutions' => Institution::query()->orderBy('name')->get(), 'roles' => Role::query()->where('guard_name', 'web')->where('name', '<>', 'student')->orderBy('name')->get()]);
    }

    public function storeStudent(Request $request, IdentityAccountService $identity): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:180'], 'email' => ['required', 'email', 'max:255', 'unique:users,email'], 'password' => ['required', 'string', 'min:12'], 'first_name' => ['required', 'string', 'max:120'], 'last_name' => ['nullable', 'string', 'max:120'], 'mobile' => ['nullable', 'string', 'max:30'], 'institution_id' => ['required', 'integer', 'exists:institutions,id'], 'programme_id' => ['nullable', 'integer', 'exists:programmes,id'], 'register_number' => ['required', 'string', 'max:80', 'unique:student_profiles,register_number'], 'admission_number' => ['nullable', 'string', 'max:80', 'unique:student_profiles,admission_number'], 'joining_year' => ['nullable', 'integer', 'min:1900', 'max:2200'], 'current_year' => ['nullable', 'integer', 'min:1', 'max:20']]);
        DB::transaction(function () use ($data, $identity): void {
            $person = Person::create(['first_name' => $data['first_name'], 'last_name' => $data['last_name'] ?? null, 'email' => $data['email'], 'mobile' => $data['mobile'] ?? null]);
            $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'person_id' => $person->id, 'is_active' => true]);
            $student = StudentProfile::create(['person_id' => $person->id, 'institution_id' => $data['institution_id'], 'programme_id' => $data['programme_id'] ?? null, 'register_number' => $data['register_number'], 'admission_number' => $data['admission_number'] ?? null, 'joining_year' => $data['joining_year'] ?? null, 'current_year' => $data['current_year'] ?? null, 'status' => 'active']);
            $identity->createStudent($user, $student->id);
            $identity->assignRoles($user, ['student']);
        });
        return redirect()->route('admin.identities.index', ['type' => 'student'])->with('status', 'Student account created with the common student role.');
    }

    public function storeStaff(Request $request, IdentityAccountService $identity): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:180'], 'email' => ['required', 'email', 'max:255', 'unique:users,email'], 'password' => ['required', 'string', 'min:12'], 'first_name' => ['required', 'string', 'max:120'], 'last_name' => ['nullable', 'string', 'max:120'], 'mobile' => ['nullable', 'string', 'max:30'], 'institution_id' => ['required', 'integer', 'exists:institutions,id'], 'department_id' => ['nullable', 'integer'], 'employee_number' => ['required', 'string', 'max:80', 'unique:staff_profiles,employee_number'], 'designation' => ['nullable', 'string', 'max:150'], 'roles' => ['required', 'array', 'min:1'], 'roles.*' => ['string', 'exists:roles,name', 'not_in:student']]);
        DB::transaction(function () use ($data, $identity): void {
            $person = Person::create(['first_name' => $data['first_name'], 'last_name' => $data['last_name'] ?? null, 'email' => $data['email'], 'mobile' => $data['mobile'] ?? null]);
            $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'person_id' => $person->id, 'is_active' => true]);
            StaffProfile::create(['person_id' => $person->id, 'institution_id' => $data['institution_id'], 'department_id' => $data['department_id'] ?? null, 'employee_number' => $data['employee_number'], 'designation' => $data['designation'] ?? null, 'status' => 'active']);
            $identity->createStaff($user, $person->id, $data['employee_number'], null, $data['designation'] ?? null);
            $identity->assignRoles($user, $data['roles']);
        });
        return redirect()->route('admin.identities.index', ['type' => 'staff'])->with('status', 'Staff account created with explicit roles.');
    }

    public function show(User $user): View
    {
        return view('administration/identities/show', ['user' => $user->load(['person', 'studentIdentity.studentProfile', 'staffIdentity']), 'roles' => Role::query()->where('guard_name', 'web')->where('name', '<>', 'student')->orderBy('name')->get()]);
    }

    public function updateRoles(Request $request, User $user, IdentityAccountService $identity): RedirectResponse
    {
        $data = $request->validate(['roles' => ['required', 'array', 'min:1'], 'roles.*' => ['string', 'exists:roles,name', 'not_in:student']]);
        abort_unless($user->isStaffAccount(), 422, 'Only staff accounts can receive editable staff roles.');
        $identity->assignRoles($user, $data['roles']);
        return back()->with('status', 'Staff roles updated.');
    }
}
