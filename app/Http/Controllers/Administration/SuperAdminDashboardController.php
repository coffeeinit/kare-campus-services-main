<?php

declare(strict_types=1);

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Models\BookingCycle;
use App\Models\FeeDue;
use App\Models\HostelApplication;
use App\Models\PaymentEvent;
use App\Models\PaymentIntent;
use App\Models\StaffIdentity;
use App\Models\StudentIdentity;
use App\Models\TransportApplication;
use App\Models\TransportBus;
use App\Models\TransportRoute;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SuperAdminDashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('administration/super-admin/dashboard', [
            'userStats' => ['total' => User::count(), 'active' => User::where('is_active', true)->count(), 'inactive' => User::where('is_active', false)->count(), 'students' => StudentIdentity::where('identity_status', 'active')->count(), 'staff' => StaffIdentity::where('identity_status', 'active')->count()],
            'roleStats' => Role::query()->withCount('users')->orderByDesc('users_count')->get(),
            'permissionCount' => Permission::count(),
            'hostelStats' => ['openCycles' => BookingCycle::hostel()->where('status', 'open')->count(), 'applications' => HostelApplication::count(), 'activeAllocations' => DB::table('hostel_allocations')->where('status', 'active')->count(), 'outstanding' => (float) FeeDue::where('source_type', 'hostel')->whereIn('status', ['due', 'partially_paid'])->sum('amount_due')],
            'transportStats' => ['openCycles' => BookingCycle::transport()->where('status', 'open')->count(), 'applications' => TransportApplication::count(), 'buses' => TransportBus::count(), 'routes' => TransportRoute::count(), 'outstanding' => (float) FeeDue::where('source_type', 'transport')->whereIn('status', ['due', 'partially_paid'])->sum('amount_due')],
            'feeStats' => ['dues' => FeeDue::count(), 'outstanding' => (float) FeeDue::whereIn('status', ['due', 'partially_paid'])->sum(DB::raw('amount_due - amount_paid')), 'payments' => PaymentIntent::count(), 'successfulPayments' => PaymentIntent::whereIn('status', ['paid', 'success', 'completed'])->count(), 'pendingEvents' => PaymentEvent::whereIn('status', ['pending', 'manual_review', 'failed'])->count()],
        ]);
    }
}
