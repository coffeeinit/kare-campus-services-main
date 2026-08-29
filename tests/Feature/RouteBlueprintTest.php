<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Routing\Route;
use Tests\TestCase;

class RouteBlueprintTest extends TestCase
{
    public function test_core_workspace_routes_are_registered(): void
    {
        $names = collect(app('router')->getRoutes()->getRoutes())
            ->map(fn (Route $route): ?string => $route->getName())
            ->filter()
            ->values();

        $this->assertTrue($names->contains('dashboard'));
        $this->assertTrue($names->contains('student.hostel.index'));
        $this->assertTrue($names->contains('student.hostel.cycles.index'));
        $this->assertTrue($names->contains('student.hostel.eligibility'));
        $this->assertTrue($names->contains('student.hostel.allocations.show'));
        $this->assertTrue($names->contains('student.hostel.applications.update'));
        $this->assertTrue($names->contains('hostel.reports.daily-mess'));
        $this->assertTrue($names->contains('hostel.reports.attendance'));
        $this->assertTrue($names->contains('student.transport.index'));
        $this->assertTrue($names->contains('finance.reconciliation.index'));
        $this->assertTrue($names->contains('hostel.dashboard'));
        $this->assertTrue($names->contains('hostel.students.index'));
        $this->assertTrue($names->contains('hostel.students.show'));
        $this->assertTrue($names->contains('hostel.cycles.store'));
        $this->assertTrue($names->contains('hostel.applications.approve'));
        $this->assertTrue($names->contains('hostel.allocations.store'));
        $this->assertTrue($names->contains('hostel.leave.approve'));
        $this->assertTrue($names->contains('hostel.attendance.store'));
        $this->assertTrue($names->contains('hostel.attendance.qr.store'));
        $this->assertTrue($names->contains('hostel.fees.index'));
        $this->assertTrue($names->contains('hostel.reports.index'));
        $this->assertTrue($names->contains('hostel.reports.export'));
        $this->assertTrue($names->contains('hostel.offline-payments.store'));
        $this->assertTrue($names->contains('transport.master.routes.store'));
        $this->assertTrue($names->contains('fees.index'));
        $this->assertTrue($names->contains('payments.index'));
        $this->assertTrue($names->contains('bills.index'));
        $this->assertTrue($names->contains('refunds.index'));
        $this->assertTrue($names->contains('permissions.index'));
        $this->assertTrue($names->contains('admin.audit.index'));
    }

    public function test_sensitive_routes_have_permission_middleware(): void
    {
        $routeByName = collect(app('router')->getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => $route->getName() !== null)
            ->keyBy(fn (Route $route): string => $route->getName());

        $this->assertContains('permission:hostel.booking.create', $routeByName['student.hostel.applications.store']->middleware());
        $this->assertContains('permission:hostel.booking.create', $routeByName['student.hostel.applications.update']->middleware());
        $this->assertContains('permission:hostel.reports.view', $routeByName['hostel.reports.attendance']->middleware());
        $this->assertSame(\App\Http\Controllers\Hostel\HostelStudentWorkspaceController::class.'@index', $routeByName['student.hostel.index']->getActionName());
        $this->assertSame(\App\Http\Controllers\Hostel\HostelApplicationController::class.'@update', $routeByName['student.hostel.applications.update']->getActionName());
        $this->assertContains('permission:transport.booking.create', $routeByName['student.transport.applications.store']->middleware());
        $this->assertContains('permission:payments.reconcile', $routeByName['finance.reconciliation.index']->middleware());
        $this->assertContains('permission:hostel.allocation.manage', $routeByName['hostel.allocations.store']->middleware());
        $this->assertContains('permission:transport.route.manage', $routeByName['transport.master.routes.store']->middleware());
        $this->assertContains('permission:transport.booking.create', $routeByName['student.transport.applications.store']->middleware());
        $this->assertSame(\App\Http\Controllers\Transport\TransportStudentController::class.'@store', $routeByName['student.transport.applications.store']->getActionName());
        $this->assertSame(\App\Http\Controllers\Transport\TransportDashboardController::class, $routeByName['transport.dashboard']->getActionName());
        $this->assertSame(\App\Http\Controllers\Hostel\HostelApplicationController::class.'@store', $routeByName['student.hostel.applications.store']->getActionName());
        $this->assertSame(\App\Http\Controllers\Hostel\HostelStudentController::class.'@index', $routeByName['hostel.students.index']->getActionName());
        $this->assertSame(\App\Http\Controllers\Hostel\HostelAllocationController::class.'@store', $routeByName['hostel.allocations.store']->getActionName());
        $this->assertContains('permission:leave.approve', $routeByName['hostel.leave.approve']->middleware());
        $this->assertContains('permission:attendance.manage', $routeByName['hostel.attendance.store']->middleware());
        $this->assertContains('permission:attendance.manage', $routeByName['hostel.attendance.qr.store']->middleware());
        $this->assertContains('permission:fees.view', $routeByName['hostel.fees.index']->middleware());
        $this->assertContains('permission:reports.export', $routeByName['hostel.reports.export']->middleware());
        $this->assertContains('permission:payments.reconcile', $routeByName['hostel.offline-payments.approve']->middleware());
        $this->assertContains('permission:audit.view', $routeByName['admin.audit.index']->middleware());
    }
}
