<?php

declare(strict_types=1);

// ---- Core Web Controllers ----
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\HealthController;
use App\Http\Controllers\Web\ModulePageController;
use App\Http\Controllers\Web\PaymentCallbackController;

// ---- Hostel Module Controllers ----
use App\Http\Controllers\Hostel\HostelAllocationController;
use App\Http\Controllers\Hostel\HostelApplicationController;
use App\Http\Controllers\Hostel\HostelChargeController;
use App\Http\Controllers\Hostel\HostelConcessionController;
use App\Http\Controllers\Hostel\HostelCycleController;
use App\Http\Controllers\Hostel\HostelDashboardController;
use App\Http\Controllers\Hostel\HostelFeeConfigurationController;
use App\Http\Controllers\Hostel\HostelFeeController;
use App\Http\Controllers\Hostel\HostelAdditionalPaymentController;
use App\Http\Controllers\Hostel\HostelGateController;
use App\Http\Controllers\Hostel\HostelIntegrationController;
use App\Http\Controllers\Hostel\HostelLifecycleController;
use App\Http\Controllers\Hostel\HostelMasterDataController;
use App\Http\Controllers\Hostel\HostelOfflinePaymentController;
use App\Http\Controllers\Hostel\HostelReceiptController;
use App\Http\Controllers\Hostel\HostelPermissionController;
use App\Http\Controllers\Hostel\HostelQrAttendanceController;
use App\Http\Controllers\Hostel\HostelReportController;
use App\Http\Controllers\Hostel\HostelOperationsController;
use App\Http\Controllers\Hostel\HostelPageController;
use App\Http\Controllers\Hostel\HostelStudentController;
use App\Http\Controllers\Hostel\HostelStudentWorkspaceController;

// ---- Transport Module Controllers ----
use App\Http\Controllers\Transport\TransportDashboardController;
use App\Http\Controllers\Transport\TransportMasterDataController;
use App\Http\Controllers\Transport\TransportMediaController;
use App\Http\Controllers\Transport\TransportOfflinePaymentController;
use App\Http\Controllers\Transport\TransportOperationsController;
use App\Http\Controllers\Transport\TransportReportController;
use App\Http\Controllers\Transport\TransportReceiptController;
use App\Http\Controllers\Transport\TransportPageController;
use App\Http\Controllers\Transport\TransportStudentController;

// ---- Finance Module Controllers ----
use App\Http\Controllers\Finance\FeeDueImportController;
use App\Http\Controllers\Finance\FeesDashboardController;
use App\Http\Controllers\Finance\FeesConfigurationController;
use App\Http\Controllers\Finance\FeesPortalController;
use App\Http\Controllers\Finance\FeesReportController;
use App\Http\Controllers\Finance\SharedReceiptController;

// ---- Administration Module Controllers ----
use App\Http\Controllers\Administration\IdentityAdministrationController;
use App\Http\Controllers\Administration\RoleAdministrationController;
use App\Http\Controllers\Administration\SuperAdminDashboardController;

// ---- NEW: Hall (Event Space) Booking Module Controllers ----
use App\Http\Controllers\Hall\HallController;
use App\Http\Controllers\Hall\HallRoomController;
use App\Http\Controllers\Hall\HallAmenityController;
use App\Http\Controllers\Hall\HallCalendarController;
use App\Http\Controllers\Hall\HallBookingController;
use App\Http\Controllers\Hall\HallPaymentController;
use App\Http\Controllers\Hall\HallApprovalController;
use App\Http\Controllers\Hall\HallReportController;
use App\Http\Controllers\Hall\HallAdminDashboardController;
use App\Http\Controllers\Hall\HallPricingController;
use App\Http\Controllers\Hall\HallPaymentReconciliationController;
use App\Http\Controllers\Hall\HallSettingsController;
use App\Http\Controllers\Hall\HallApprovalFlowController;
use App\Http\Controllers\Hall\HallPaymentWebhookController;

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web route catalogue
|--------------------------------------------------------------------------
| All server-rendered application routes live here. The old PHP filenames
| are preserved in comments beside the new route groups for traceability.
| Business logic is implemented in controllers, Form Requests, Policies,
| actions/services, and transactions—not in route closures.
*/

Route::get('/', DashboardController::class)->name('dashboard');
Route::get('/health', HealthController::class)->name('health');

// Authentication and account access: legacy login.php, offline_login.php.
Route::middleware('guest')->group(function (): void {
    Route::get('/login', ModulePageController::class)->defaults('module', 'Identity')->defaults('title', 'Sign in')->name('login');
    Route::post('/login', ModulePageController::class)->middleware('throttle:10,1')->defaults('module', 'Identity')->defaults('title', 'Sign in')->name('login.store');
    Route::get('/forgot-password', ModulePageController::class)->defaults('module', 'Identity')->defaults('title', 'Reset password')->name('password.request');
    Route::post('/forgot-password', ModulePageController::class)->middleware('throttle:5,1')->defaults('module', 'Identity')->defaults('title', 'Reset password')->name('password.email');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', ModulePageController::class)->defaults('module', 'Identity')->defaults('title', 'Sign out')->name('logout');
    Route::get('/profile', ModulePageController::class)->middleware('permission:profile.view')->defaults('module', 'Profile')->defaults('title', 'Profile')->name('profile.show');
    Route::put('/profile', ModulePageController::class)->middleware('permission:profile.update')->defaults('module', 'Profile')->defaults('title', 'Update profile')->name('profile.update');
    Route::get('/notifications', ModulePageController::class)->middleware('permission:profile.view')->defaults('module', 'Notifications')->defaults('title', 'Notifications')->name('notifications.index');
    Route::get('/notifications/{notification}', ModulePageController::class)->middleware('permission:profile.view')->defaults('module', 'Notifications')->defaults('title', 'Notification')->name('notifications.show');
    Route::post('/notifications/{notification}/read', ModulePageController::class)->middleware('permission:profile.view')->defaults('module', 'Notifications')->defaults('title', 'Mark notification read')->name('notifications.read');
});

// Student workspace: legacy registration.php, select.php, booking_dashboard.php,
// student_fees.php, student_details_back.php, apply_leave.php, and print.php.
Route::middleware(['auth', 'permission:profile.view'])->prefix('student')->name('student.')->group(function (): void {
    Route::get('/', ModulePageController::class)->defaults('module', 'Student')->defaults('title', 'Student overview')->name('dashboard');
    Route::get('/profile', ModulePageController::class)->defaults('module', 'Student')->defaults('title', 'Student profile')->name('profile');
    Route::put('/profile', ModulePageController::class)->middleware('permission:profile.update')->defaults('module', 'Student')->defaults('title', 'Update student profile')->name('profile.update');
    Route::get('/academic-context', ModulePageController::class)->defaults('module', 'Student')->defaults('title', 'Academic context')->name('academic_context');
    Route::get('/fees', [FeesPortalController::class, 'myDues'])->middleware('permission:fees.view')->name('fees.index');
    Route::get('/payments', [FeesPortalController::class, 'myPayments'])->middleware('permission:payments.view')->name('payments.index');
    Route::get('/payments/{payment}', [FeesPortalController::class, 'myPayment'])->middleware('permission:payments.view')->name('payments.show');
    Route::get('/receipts/{receipt}', [SharedReceiptController::class, 'show'])->middleware('permission:payments.view')->name('receipts.show');

    // Student Hostel endpoints: registration*.php, hostel_selector.php, hostel_confirm*.php.
    Route::prefix('hostel')->name('hostel.')->middleware('permission:hostel.booking.view')->group(function (): void {
        Route::get('/', [HostelStudentWorkspaceController::class, 'index'])->name('index');
        Route::get('/cycles', [HostelStudentWorkspaceController::class, 'cycles'])->name('cycles.index');
        Route::get('/eligibility', [HostelStudentWorkspaceController::class, 'eligibility'])->name('eligibility');
        Route::get('/applications', [HostelApplicationController::class, 'index'])->defaults('title', 'My hostel applications')->name('applications.index');
        Route::get('/applications/create', [HostelApplicationController::class, 'create'])->middleware('permission:hostel.booking.create')->name('applications.create');
        Route::post('/applications', [HostelApplicationController::class, 'store'])->middleware('permission:hostel.booking.create')->name('applications.store');
        Route::get('/applications/{application}', [HostelApplicationController::class, 'show'])->name('applications.show');
        Route::get('/applications/{application}/edit', [HostelApplicationController::class, 'edit'])->middleware('permission:hostel.booking.create')->name('applications.edit');
        Route::put('/applications/{application}', [HostelApplicationController::class, 'update'])->middleware('permission:hostel.booking.create')->name('applications.update');
        Route::post('/applications/{application}/payment-intent', [HostelApplicationController::class, 'paymentIntent'])->middleware('permission:payments.create')->name('applications.payment-intent');
        Route::post('/applications/{application}/submit', [HostelApplicationController::class, 'submit'])->middleware('permission:hostel.booking.create')->name('applications.submit');
        Route::post('/applications/{application}/cancel', [HostelApplicationController::class, 'cancel'])->middleware('permission:hostel.booking.create')->name('applications.cancel');
        Route::get('/allocations', [HostelStudentWorkspaceController::class, 'allocations'])->middleware('permission:hostel.booking.view')->name('allocations.index');
        Route::get('/allocations/{allocation}', [HostelStudentWorkspaceController::class, 'allocationShow'])->middleware('permission:hostel.booking.view')->name('allocations.show');
        Route::get('/leave', [HostelOperationsController::class, 'leaveIndex'])->name('leave.index');
        Route::get('/leave/create', [HostelOperationsController::class, 'leaveCreate'])->middleware('permission:leave.create')->name('leave.create');
        Route::post('/leave', [HostelOperationsController::class, 'leaveStore'])->middleware('permission:leave.create')->name('leave.store');
        Route::post('/leave/{leaveRequest}/cancel', [HostelOperationsController::class, 'leaveCancel'])->middleware('permission:leave.create')->name('leave.cancel');
        Route::get('/attendance', [HostelOperationsController::class, 'attendanceIndex'])->middleware('permission:attendance.view')->name('attendance.index');
        Route::get('/permissions', [HostelPermissionController::class, 'studentIndex'])->middleware('permission:permission.create')->name('permissions.index');
        Route::post('/permissions', [HostelPermissionController::class, 'studentStore'])->middleware('permission:permission.create')->name('permissions.store');
    });

    // Student Transport endpoints: registration.php, select.php, booking_dashboard.php.
    Route::prefix('transport')->name('transport.')->middleware('permission:transport.booking.view')->group(function (): void {
        Route::get('/', [TransportStudentController::class, 'index'])->name('index');
        Route::get('/cycles', [TransportStudentController::class, 'index'])->name('cycles.index');
        Route::get('/profile', [TransportStudentController::class, 'profile'])->name('profile.edit');
        Route::put('/profile', [TransportStudentController::class, 'updateProfile'])->name('profile.update');
        Route::get('/applications', [TransportStudentController::class, 'index'])->name('applications.index');
        Route::get('/applications/create/{cycle}', [TransportStudentController::class, 'create'])->middleware('permission:transport.booking.create')->name('applications.create');
        Route::post('/applications', [TransportStudentController::class, 'store'])->middleware('permission:transport.booking.create')->name('applications.store');
        Route::get('/applications/{application}', [TransportStudentController::class, 'show'])->name('applications.show');
        Route::post('/applications/{application}/payment-intent', [TransportStudentController::class, 'pay'])->middleware('permission:payments.create')->name('applications.payment-intent');
        Route::post('/applications/{application}/cancel', [TransportStudentController::class, 'cancel'])->middleware('permission:transport.booking.cancel')->name('applications.cancel');
        Route::post('/bookings/{booking}/change-request', [TransportOperationsController::class, 'requestChange'])->middleware('permission:transport.booking.update')->name('bookings.change-request');
        Route::post('/media/student-photo', [TransportMediaController::class, 'uploadStudentPhoto'])->middleware('permission:transport.media.manage')->name('media.student-photo.store');
        Route::get('/receipts', [TransportReceiptController::class, 'index'])->middleware('permission:transport.payments.view')->name('receipts.index');
        Route::get('/receipts/{payment}', [TransportReceiptController::class, 'show'])->middleware('permission:transport.payments.view')->name('receipts.show');
        Route::get('/receipts/{receipt}/print', [TransportReceiptController::class, 'print'])->middleware('permission:transport.payments.view')->name('receipts.print');
        Route::get('/receipts/{receipt}/pdf', [TransportReceiptController::class, 'pdf'])->middleware('permission:transport.payments.view')->name('receipts.pdf');
        Route::get('/offline-payments', [TransportOfflinePaymentController::class, 'index'])->middleware('permission:transport.payments.view')->name('offline-payments.index');
        Route::post('/offline-payments', [TransportOfflinePaymentController::class, 'store'])->middleware('permission:payments.create')->name('offline-payments.store');
    });

    Route::get('/requests', ModulePageController::class)->defaults('module', 'Student Requests')->defaults('title', 'My requests')->name('requests.index');
    Route::get('/requests/create', HostelPageController::class)->middleware('permission:leave.create')->defaults('module', 'Student Requests')->defaults('title', 'Create request')->name('requests.create');
    Route::post('/requests', HostelPageController::class)->middleware('permission:leave.create')->defaults('module', 'Student Requests')->defaults('title', 'Submit request')->name('requests.store');
});

// Staff and faculty workspace: legacy approval, leave, attendance, and reports pages.
Route::middleware(['auth', 'permission:reports.view'])->prefix('staff')->name('staff.')->group(function (): void {
    Route::get('/', ModulePageController::class)->defaults('module', 'Staff Workspace')->defaults('title', 'Operations overview')->name('dashboard');
    Route::get('/profile', ModulePageController::class)->middleware('permission:profile.view')->defaults('module', 'Staff Workspace')->defaults('title', 'Staff profile')->name('profile');
    Route::get('/approvals', ModulePageController::class)->defaults('module', 'Approvals')->defaults('title', 'Approval queue')->name('approvals.index');
    Route::get('/approvals/{approval}', ModulePageController::class)->defaults('module', 'Approvals')->defaults('title', 'Approval detail')->name('approvals.show');
    Route::post('/approvals/{approval}/approve', ModulePageController::class)->middleware('role_or_permission:hostel.booking.approve|transport.booking.approve')->defaults('module', 'Approvals')->defaults('title', 'Approve request')->name('approvals.approve');
    Route::post('/approvals/{approval}/reject', ModulePageController::class)->middleware('role_or_permission:hostel.booking.approve|transport.booking.approve')->defaults('module', 'Approvals')->defaults('title', 'Reject request')->name('approvals.reject');
    Route::get('/leave', ModulePageController::class)->middleware('permission:leave.approve')->defaults('module', 'Staff Operations')->defaults('title', 'Leave approvals')->name('leave.index');
    Route::post('/leave/{request}/approve', ModulePageController::class)->middleware('permission:leave.approve')->defaults('module', 'Staff Operations')->defaults('title', 'Approve leave')->name('leave.approve');
    Route::post('/leave/{request}/reject', ModulePageController::class)->middleware('permission:leave.approve')->defaults('module', 'Staff Operations')->defaults('title', 'Reject leave')->name('leave.reject');
    Route::get('/attendance', ModulePageController::class)->middleware('permission:attendance.view')->defaults('module', 'Staff Operations')->defaults('title', 'Attendance')->name('attendance.index');
    Route::post('/attendance', ModulePageController::class)->middleware('permission:attendance.manage')->defaults('module', 'Staff Operations')->defaults('title', 'Record attendance')->name('attendance.store');
    Route::get('/reports', ModulePageController::class)->defaults('module', 'Reports')->defaults('title', 'Staff reports')->name('reports.index');
    Route::get('/reports/{report}', ModulePageController::class)->defaults('module', 'Reports')->defaults('title', 'Staff report')->name('reports.show');
    Route::get('/reports/{report}/export', ModulePageController::class)->middleware('permission:reports.export')->defaults('module', 'Reports')->defaults('title', 'Export staff report')->name('reports.export');
});

// Shared platform aliases. Domain-specific routes remain under /hostel and /transport.
Route::middleware('auth')->group(function (): void {
    Route::get('/fees', [FeesPortalController::class, 'dues'])->middleware('permission:fees.view')->name('fees.index');
    Route::get('/payments', [FeesPortalController::class, 'transactions'])->middleware('permission:payments.view')->name('payments.index');
    Route::get('/payments/{payment}', [FeesPortalController::class, 'transaction'])->middleware('permission:payments.view')->name('payments.show');
    Route::get('/bills', [FeesPortalController::class, 'dues'])->middleware('permission:fees.view')->name('bills.index');
    Route::get('/bills/{bill}', [FeesPortalController::class, 'studentFees'])->middleware('permission:fees.view')->name('bills.show');
    Route::get('/refunds', [FeesPortalController::class, 'refunds'])->middleware('permission:payments.refund')->name('refunds.index');
    Route::post('/refunds', [FeesPortalController::class, 'requestRefund'])->middleware('permission:payments.refund')->name('refunds.store');
    Route::get('/reports', [FeesReportController::class, 'index'])->middleware('permission:reports.view')->name('reports.index');
    Route::get('/audit', ModulePageController::class)->middleware('permission:audit.view')->defaults('module', 'Audit')->defaults('title', 'Audit log')->name('audit.index');
    Route::get('/staff', ModulePageController::class)->middleware('permission:reports.view')->defaults('module', 'Staff')->defaults('title', 'Staff workspace')->name('staff.shortcut');
    Route::get('/users', ModulePageController::class)->middleware('permission:users.manage')->defaults('module', 'Administration')->defaults('title', 'Users')->name('users.index');
    Route::get('/roles', [RoleAdministrationController::class, 'index'])->middleware('permission:roles.manage')->name('roles.index');
    Route::get('/permissions', [RoleAdministrationController::class, 'permissions'])->middleware('permission:roles.manage')->name('permissions.index');
});

// Finance and Fees: legacy fees_head.php, upload_due.php, fees_transaction.php,
// pg_transactions.php, status_*.php, reports.php, and bulk import pages.
Route::middleware(['auth', 'permission:fees.view'])->prefix('finance')->name('finance.')->group(function (): void {
    Route::get('/', FeesDashboardController::class)->name('dashboard');
    Route::get('/fee-heads', [FeesConfigurationController::class, 'index'])->middleware('permission:fees.manage')->name('fee_heads.index');
    Route::get('/fee-heads/create', [FeesConfigurationController::class, 'index'])->middleware('permission:fees.manage')->name('fee_heads.create');
    Route::post('/fee-heads', [FeesConfigurationController::class, 'storeHead'])->middleware('permission:fees.manage')->name('fee_heads.store');
    Route::put('/fee-heads/{head}', [FeesConfigurationController::class, 'updateHead'])->middleware('permission:fees.manage')->name('fee_heads.update');
    Route::get('/schedules', [FeesConfigurationController::class, 'index'])->middleware('permission:fees.manage')->name('schedules.index');
    Route::get('/schedules/create', [FeesConfigurationController::class, 'index'])->middleware('permission:fees.manage')->name('schedules.create');
    Route::post('/schedules', [FeesConfigurationController::class, 'storeSchedule'])->middleware('permission:fees.manage')->name('schedules.store');
    Route::put('/schedules/{schedule}', [FeesConfigurationController::class, 'updateSchedule'])->middleware('permission:fees.manage')->name('schedules.update');
    Route::get('/dues', [FeesPortalController::class, 'dues'])->middleware('permission:fees.view')->name('dues.index');
    Route::patch('/dues/{due}/status', [FeesPortalController::class, 'updateDueStatus'])->middleware('permission:fees.assess')->name('dues.status.update');
    Route::get('/dues/import', [FeeDueImportController::class, 'create'])->middleware('permission:fees.assess')->name('dues.import.create');
    Route::post('/dues/import', [FeeDueImportController::class, 'store'])->middleware('permission:fees.assess')->name('dues.import');
    Route::get('/dues/import/{import}', [FeeDueImportController::class, 'show'])->middleware('permission:fees.assess')->name('dues.import.show');
    Route::get('/students/{student}/fees', [FeesPortalController::class, 'studentFees'])->middleware('permission:fees.view')->name('students.fees');
    Route::get('/transactions', [FeesPortalController::class, 'transactions'])->middleware('permission:payments.view')->name('transactions.index');
    Route::get('/transactions/{transaction}', [FeesPortalController::class, 'transaction'])->middleware('permission:payments.view')->name('transactions.show');
    Route::get('/reconciliation', [FeesPortalController::class, 'reconciliation'])->middleware('permission:payments.reconcile')->name('reconciliation.index');
    Route::get('/reconciliation/{event}', [FeesPortalController::class, 'reconciliationShow'])->middleware('permission:payments.reconcile')->name('reconciliation.show');
    Route::post('/reconciliation/{event}/retry', [FeesPortalController::class, 'retryReconciliation'])->middleware('permission:payments.reconcile')->name('reconciliation.retry');
    Route::get('/refunds', [FeesPortalController::class, 'refunds'])->middleware('permission:payments.refund')->name('refunds.index');
    Route::post('/refunds', [FeesPortalController::class, 'requestRefund'])->middleware('permission:payments.refund')->name('refunds.store');
    Route::get('/reports', [FeesReportController::class, 'index'])->middleware('permission:reports.view')->name('reports.index');
    Route::get('/reports/export', [FeesReportController::class, 'export'])->middleware('permission:reports.export')->name('reports.export');
    Route::get('/reports/export.xlsx', [FeesReportController::class, 'exportXlsx'])->middleware('permission:reports.export')->name('reports.export.xlsx');
});

// Hostel operations: legacy add_new_hostel*.php, hostel_config*.php,
// registration*.php, get_rooms.php, del_and_assign.php, attendance*, leave*, reports*.
Route::middleware(['auth', 'permission:hostel.booking.view'])->prefix('hostel')->name('hostel.')->group(function (): void {
    Route::get('/', HostelDashboardController::class)->name('dashboard');
    Route::get('/cycles', [HostelCycleController::class, 'index'])->middleware('permission:hostel.master_data.manage')->name('cycles.index');
    Route::get('/cycles/create', [HostelCycleController::class, 'create'])->middleware('permission:hostel.master_data.manage')->name('cycles.create');
    Route::post('/cycles', [HostelCycleController::class, 'store'])->middleware('permission:hostel.master_data.manage')->name('cycles.store');
    Route::get('/cycles/{cycle}/edit', [HostelCycleController::class, 'edit'])->middleware('permission:hostel.master_data.manage')->name('cycles.edit');
    Route::put('/cycles/{cycle}', [HostelCycleController::class, 'update'])->middleware('permission:hostel.master_data.manage')->name('cycles.update');
    Route::post('/cycles/{cycle}/open', [HostelCycleController::class, 'open'])->middleware('permission:hostel.master_data.manage')->name('cycles.open');
    Route::post('/cycles/{cycle}/close', [HostelCycleController::class, 'close'])->middleware('permission:hostel.master_data.manage')->name('cycles.close');
    Route::get('/students', [HostelStudentController::class, 'index'])->middleware('permission:hostel.booking.view')->name('students.index');
    Route::get('/students/{student}', [HostelStudentController::class, 'show'])->middleware('permission:hostel.booking.view')->name('students.show');
    Route::get('/students/{student}/edit', [HostelLifecycleController::class, 'studentEdit'])->middleware('permission:users.manage')->name('students.edit');
    Route::put('/students/{student}', [HostelLifecycleController::class, 'studentUpdate'])->middleware('permission:users.manage')->name('students.update');
    Route::get('/applications', [HostelApplicationController::class, 'index'])->defaults('title', 'Hostel applications')->name('applications.index');
    Route::get('/applications/{application}', [HostelApplicationController::class, 'show'])->name('applications.show');
    Route::post('/applications/{application}/approve', [HostelApplicationController::class, 'approve'])->middleware('permission:hostel.booking.approve')->name('applications.approve');
    Route::post('/applications/{application}/reject', [HostelApplicationController::class, 'reject'])->middleware('permission:hostel.booking.approve')->name('applications.reject');
    Route::get('/hostels', [HostelMasterDataController::class, 'hostels'])->middleware('permission:hostel.master_data.manage')->name('master.hostels.index');
    Route::post('/hostels', [HostelMasterDataController::class, 'storeHostel'])->middleware('permission:hostel.master_data.manage')->name('master.hostels.store');
    Route::get('/hostels/close', [HostelLifecycleController::class, 'hostels'])->middleware('permission:hostel.master_data.manage')->name('master.hostels.close.index');
    Route::patch('/hostels/{hostel}/close', [HostelLifecycleController::class, 'close'])->middleware('permission:hostel.master_data.manage')->name('master.hostels.close');
    Route::get('/charges', [HostelChargeController::class, 'index'])->middleware('permission:hostel.master_data.manage')->name('charges.index');
    Route::post('/charges', [HostelChargeController::class, 'store'])->middleware('permission:hostel.master_data.manage')->name('charges.store');
    Route::patch('/charges/{charge}/deactivate', [HostelChargeController::class, 'deactivate'])->middleware('permission:hostel.master_data.manage')->name('charges.deactivate');
    Route::get('/rooms', [HostelMasterDataController::class, 'rooms'])->middleware('permission:hostel.master_data.manage')->name('master.rooms.index');
    Route::post('/rooms', [HostelMasterDataController::class, 'storeRoom'])->middleware('permission:hostel.master_data.manage')->name('master.rooms.store');
    Route::put('/rooms/{room}', [HostelMasterDataController::class, 'updateRoom'])->middleware('permission:hostel.master_data.manage')->name('master.rooms.update');
    Route::put('/beds/{bed}', [HostelMasterDataController::class, 'updateBed'])->middleware('permission:hostel.master_data.manage')->name('master.beds.update');
    Route::get('/allocations', [HostelAllocationController::class, 'index'])->middleware('permission:hostel.allocation.manage')->name('allocations.index');
    Route::post('/allocations', [HostelAllocationController::class, 'store'])->middleware('permission:hostel.allocation.manage')->name('allocations.store');
    Route::get('/allocations/{allocation}', [HostelAllocationController::class, 'show'])->middleware('permission:hostel.allocation.manage')->name('allocations.show');
    Route::put('/allocations/{allocation}', [HostelAllocationController::class, 'update'])->middleware('permission:hostel.allocation.manage')->name('allocations.update');
    Route::post('/allocations/{allocation}/release', [HostelAllocationController::class, 'release'])->middleware('permission:hostel.allocation.manage')->name('allocations.release');
    Route::get('/attendance', [HostelOperationsController::class, 'attendanceIndex'])->middleware('permission:attendance.view')->name('attendance.index');
    Route::post('/attendance', [HostelOperationsController::class, 'attendanceStore'])->middleware('permission:attendance.manage')->name('attendance.store');
    Route::get('/attendance/qr', [HostelQrAttendanceController::class, 'index'])->middleware('permission:attendance.manage')->name('attendance.qr.index');
    Route::post('/attendance/qr', [HostelQrAttendanceController::class, 'store'])->middleware('permission:attendance.manage')->name('attendance.qr.store');
    Route::get('/leave', [HostelOperationsController::class, 'leaveIndex'])->middleware('permission:leave.approve')->name('leave.index');
    Route::get('/permissions', [HostelPermissionController::class, 'staffIndex'])->middleware('permission:permission.approve')->name('permissions.index');
    Route::post('/permissions/{permissionRequest}/approve', [HostelPermissionController::class, 'approve'])->middleware('permission:permission.approve')->name('permissions.approve');
    Route::post('/permissions/{permissionRequest}/reject', [HostelPermissionController::class, 'reject'])->middleware('permission:permission.approve')->name('permissions.reject');
    Route::post('/staff-assignments', [HostelPermissionController::class, 'assignStaff'])->middleware('permission:hostel.master_data.manage')->name('staff.assignments.store');
    Route::post('/leave/{leaveRequest}/approve', [HostelOperationsController::class, 'leaveApprove'])->middleware('permission:leave.approve')->name('leave.approve');
    Route::post('/leave/{leaveRequest}/reject', [HostelOperationsController::class, 'leaveReject'])->middleware('permission:leave.approve')->name('leave.reject');
    Route::get('/concessions', [HostelConcessionController::class, 'index'])->middleware('permission:hostel.master_data.manage')->name('concessions.index');
    Route::post('/concessions/types', [HostelConcessionController::class, 'storeType'])->middleware('permission:hostel.master_data.manage')->name('concessions.types.store');
    Route::post('/concessions', [HostelConcessionController::class, 'store'])->middleware('permission:hostel.master_data.manage')->name('concessions.store');
    Route::post('/concessions/{concession}/approve', [HostelConcessionController::class, 'approve'])->middleware('permission:hostel.master_data.manage')->name('concessions.approve');
    Route::post('/concessions/{concession}/reject', [HostelConcessionController::class, 'reject'])->middleware('permission:hostel.master_data.manage')->name('concessions.reject');
    Route::patch('/fees/{due}/status', [HostelFeeController::class, 'updateStatus'])->middleware('permission:hostel.master_data.manage')->name('fees.status.update');
    Route::get('/fees', [HostelFeeController::class, 'index'])->middleware('permission:fees.view')->name('fees.index');
    Route::get('/fees/configuration', [HostelFeeConfigurationController::class, 'index'])->middleware('permission:fees.manage')->name('fees.configuration');
    Route::post('/fees/configuration/heads', [HostelFeeConfigurationController::class, 'storeHead'])->middleware('permission:fees.manage')->name('fees.configuration.heads.store');
    Route::post('/fees/configuration/schedules', [HostelFeeConfigurationController::class, 'storeSchedule'])->middleware('permission:fees.manage')->name('fees.configuration.schedules.store');
    Route::get('/receipts', [HostelReceiptController::class, 'index'])->middleware('permission:payments.view|payments.reconcile')->name('receipts.index');
    Route::get('/receipts/{payment}', [HostelReceiptController::class, 'show'])->middleware('permission:payments.view|payments.reconcile')->name('receipts.show');
    Route::get('/receipts/{receipt}/print', [HostelReceiptController::class, 'print'])->middleware('permission:payments.view|payments.reconcile')->name('receipts.print');
    Route::get('/receipts/{receipt}/pdf', [HostelReceiptController::class, 'pdf'])->middleware('permission:payments.view|payments.reconcile')->name('receipts.pdf');
    Route::get('/additional-payments', [HostelAdditionalPaymentController::class, 'index'])->middleware('permission:payments.reconcile')->name('additional-payments.index');
    Route::post('/additional-payments/{payment}/reject', [HostelAdditionalPaymentController::class, 'reject'])->middleware('permission:payments.reconcile')->name('additional-payments.reject');
    Route::get('/offline-payments', [HostelOfflinePaymentController::class, 'index'])->middleware('permission:payments.reconcile')->name('offline-payments.index');
    Route::post('/offline-payments', [HostelOfflinePaymentController::class, 'store'])->middleware('permission:payments.create')->name('offline-payments.store');
    Route::post('/offline-payments/{payment}/approve', [HostelOfflinePaymentController::class, 'approve'])->middleware('permission:payments.reconcile')->name('offline-payments.approve');
    Route::post('/offline-payments/{payment}/reject', [HostelOfflinePaymentController::class, 'reject'])->middleware('permission:payments.reconcile')->name('offline-payments.reject');
    Route::get('/integrations/health', [HostelIntegrationController::class, 'health'])->middleware('permission:integrations.manage')->name('integrations.health');
    Route::get('/gate', [HostelGateController::class, 'index'])->middleware('permission:hostel.gate.scan')->name('gate.index');
    Route::post('/gate/scan', [HostelGateController::class, 'scan'])->middleware('permission:hostel.gate.scan')->name('gate.scan');
    Route::get('/gate/qr-token/{studentId}/{date}', [HostelGateController::class, 'token'])->middleware('permission:hostel.gate.scan')->name('gate.qr-token');
    Route::get('/reports', [HostelReportController::class, 'index'])->middleware('permission:hostel.reports.view')->name('reports.index');
    Route::get('/reports/daily-mess', [HostelReportController::class, 'dailyMess'])->middleware('permission:hostel.reports.view')->name('reports.daily-mess');
    Route::get('/reports/attendance', [HostelReportController::class, 'attendanceReport'])->middleware('permission:hostel.reports.view')->name('reports.attendance');
    Route::get('/reports/leave', [HostelReportController::class, 'leaveReport'])->middleware('permission:hostel.reports.view')->name('reports.leave');
    Route::get('/reports/finance', [HostelReportController::class, 'financeReport'])->middleware('permission:hostel.reports.view')->name('reports.finance');
    Route::get('/reports/finance/export', [HostelReportController::class, 'financeExport'])->middleware('permission:reports.export')->name('reports.finance.export');
    Route::get('/reports/export', [HostelReportController::class, 'export'])->middleware('permission:reports.export')->name('reports.export');
    Route::get('/reports/{report}/export', [HostelReportController::class, 'exportNamed'])->middleware('permission:reports.export')->name('reports.export.legacy');
    Route::get('/reports/{report}/xlsx', [HostelReportController::class, 'exportXlsx'])->middleware('permission:reports.export')->name('reports.export.xlsx');
    Route::get('/reports/{report}', [HostelReportController::class, 'show'])->middleware('permission:hostel.reports.view')->name('reports.show');
});

// Transport operations: legacy route.php, bus_approval.php, registration.php,
// booking_dashboard.php, booking_report.php, payment*.php, and run_bill_raise.php.
Route::middleware(['auth', 'permission:transport.dashboard.view'])->prefix('transport')->name('transport.')->group(function (): void {
    Route::get('/', TransportDashboardController::class)->name('dashboard');
    Route::get('/applications', [TransportOperationsController::class, 'applications'])->middleware('permission:transport.booking.view')->name('applications.index');
    Route::get('/applications/{application}', [TransportOperationsController::class, 'show'])->middleware('permission:transport.booking.view')->name('applications.show');
    Route::post('/applications/{application}/approve', [TransportOperationsController::class, 'approve'])->middleware('permission:transport.booking.approve')->name('applications.approve');
    Route::post('/applications/{application}/reject', [TransportOperationsController::class, 'reject'])->middleware('permission:transport.booking.approve')->name('applications.reject');
    Route::post('/offline-payments/{payment}/approve', [TransportOfflinePaymentController::class, 'approve'])->middleware('permission:transport.payments.reconcile')->name('offline-payments.approve');
    Route::post('/offline-payments/{payment}/reject', [TransportOfflinePaymentController::class, 'reject'])->middleware('permission:transport.payments.reconcile')->name('offline-payments.reject');
    Route::post('/bookings/{booking}/assign-bus', [TransportOperationsController::class, 'assignBus'])->middleware('permission:transport.allocation.manage')->name('bookings.assign-bus');
    Route::get('/change-requests', [TransportOperationsController::class, 'changeRequests'])->middleware('permission:transport.approvals.view')->name('change-requests.index');
    Route::post('/change-requests/{change}/approve', [TransportOperationsController::class, 'approveChange'])->middleware('permission:transport.approvals.manage')->name('change-requests.approve');
    Route::post('/change-requests/{change}/reject', [TransportOperationsController::class, 'rejectChange'])->middleware('permission:transport.approvals.manage')->name('change-requests.reject');
    Route::get('/master', [TransportMasterDataController::class, 'index'])->middleware('permission:transport.route.view')->name('master.index');
    Route::get('/master/buses', [TransportMasterDataController::class, 'buses'])->middleware('permission:transport.fleet.view')->name('master.buses.index');
    Route::get('/master/stops', [TransportMasterDataController::class, 'stops'])->middleware('permission:transport.route.view')->name('master.stops.index');
    Route::get('/master/routes', [TransportMasterDataController::class, 'routes'])->middleware('permission:transport.route.view')->name('master.routes.index');
    Route::get('/master/cycles', [TransportMasterDataController::class, 'cycles'])->middleware('permission:transport.registration.view')->name('master.cycles.index');
    Route::post('/master/buses', [TransportMasterDataController::class, 'storeBus'])->middleware('permission:transport.fleet.manage')->name('master.buses.store');
    Route::put('/master/buses/{bus}', [TransportMasterDataController::class, 'updateBus'])->middleware('permission:transport.fleet.manage')->name('master.buses.update');
    Route::post('/master/stops', [TransportMasterDataController::class, 'storeStop'])->middleware('permission:transport.route.manage')->name('master.stops.store');
    Route::post('/master/routes', [TransportMasterDataController::class, 'storeRoute'])->middleware('permission:transport.route.manage')->name('master.routes.store');
    Route::put('/master/routes/{route}', [TransportMasterDataController::class, 'updateRoute'])->middleware('permission:transport.route.manage')->name('master.routes.update');
    Route::post('/master/cycles', [TransportMasterDataController::class, 'storeCycle'])->middleware('permission:transport.registration.manage')->name('master.cycles.store');
    Route::post('/master/cycles/{cycle}/open', [TransportMasterDataController::class, 'openCycle'])->middleware('permission:transport.registration.manage')->name('master.cycles.open');
    Route::post('/master/cycles/{cycle}/close', [TransportMasterDataController::class, 'closeCycle'])->middleware('permission:transport.registration.manage')->name('master.cycles.close');
    Route::get('/reports', [TransportReportController::class, 'index'])->middleware('permission:transport.reports.view')->name('reports.index');
    Route::get('/reports/export', [TransportReportController::class, 'export'])->middleware('permission:transport.reports.export')->name('reports.export');
    Route::get('/reports/export.xlsx', [TransportReportController::class, 'exportXlsx'])->middleware('permission:transport.reports.export')->name('reports.export.xlsx');
});

// Super Admin has a dedicated global permission and must not depend on the
// ordinary user-management permission.
Route::middleware(['auth', 'permission:global.dashboard.view'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/super-admin', SuperAdminDashboardController::class)->name('super_admin.dashboard');
});

// System administration and integrations: legacy config pages, user pages,
// call_api.php, coe_api.php, and scheduled/payment integration controls.
Route::middleware(['auth', 'permission:users.manage'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', ModulePageController::class)->defaults('module', 'Administration')->defaults('title', 'System administration')->name('dashboard');
    Route::get('/users', [IdentityAdministrationController::class, 'index'])->middleware('permission:users.manage')->name('users.index');
    Route::get('/users/create', [IdentityAdministrationController::class, 'createStudent'])->middleware('permission:users.manage')->name('users.create');
    Route::post('/users', [IdentityAdministrationController::class, 'storeStudent'])->middleware('permission:users.manage')->name('users.store');
    Route::get('/users/{user}', [IdentityAdministrationController::class, 'show'])->middleware('permission:users.manage')->name('users.show');
    Route::put('/users/{user}/roles', [IdentityAdministrationController::class, 'updateRoles'])->middleware('permission:roles.manage')->name('users.roles.update');
    Route::get('/identities/students/create', [IdentityAdministrationController::class, 'createStudent'])->middleware('permission:users.manage')->name('identities.students.create');
    Route::post('/identities/students', [IdentityAdministrationController::class, 'storeStudent'])->middleware('permission:users.manage')->name('identities.students.store');
    Route::get('/identities/staff/create', [IdentityAdministrationController::class, 'createStaff'])->middleware('permission:users.manage')->name('identities.staff.create');
    Route::post('/identities/staff', [IdentityAdministrationController::class, 'storeStaff'])->middleware('permission:users.manage')->name('identities.staff.store');
    Route::get('/roles', [RoleAdministrationController::class, 'index'])->middleware('permission:roles.manage')->name('roles.index');
    Route::post('/roles', [RoleAdministrationController::class, 'store'])->middleware('permission:roles.manage')->name('roles.store');
    Route::put('/roles/{role}', [RoleAdministrationController::class, 'update'])->middleware('permission:roles.manage')->name('roles.update');
    Route::delete('/roles/{role}', [RoleAdministrationController::class, 'destroy'])->middleware('permission:roles.manage')->name('roles.destroy');
    Route::get('/academic-periods', ModulePageController::class)->middleware('permission:academic_periods.manage')->defaults('module', 'Administration')->defaults('title', 'Academic periods')->name('academic_periods.index');
    Route::post('/academic-periods', ModulePageController::class)->middleware('permission:academic_periods.manage')->defaults('module', 'Administration')->defaults('title', 'Create academic period')->name('academic_periods.store');
    Route::put('/academic-periods/{period}', ModulePageController::class)->middleware('permission:academic_periods.manage')->defaults('module', 'Administration')->defaults('title', 'Update academic period')->name('academic_periods.update');
    Route::get('/audit', ModulePageController::class)->middleware('permission:audit.view')->defaults('module', 'Audit')->defaults('title', 'Audit log')->name('audit.index');
    Route::get('/audit/{event}', ModulePageController::class)->middleware('permission:audit.view')->defaults('module', 'Audit')->defaults('title', 'Audit event')->name('audit.show');
    Route::get('/integrations', ModulePageController::class)->middleware('permission:integrations.manage')->defaults('module', 'Integrations')->defaults('title', 'Integrations')->name('integrations.index');
    Route::get('/integrations/health', ModulePageController::class)->middleware('permission:integrations.manage')->defaults('module', 'Integrations')->defaults('title', 'Integration health')->name('integrations.health');
    Route::get('/integrations/jobs', ModulePageController::class)->middleware('permission:integrations.manage')->defaults('module', 'Integrations')->defaults('title', 'Integration jobs')->name('integrations.jobs.index');
    Route::post('/integrations/jobs/{job}/retry', ModulePageController::class)->middleware('permission:integrations.manage')->defaults('module', 'Integrations')->defaults('title', 'Retry integration job')->name('integrations.jobs.retry');
});

// Signed external payment callbacks: legacy billdesk_payback.php, status*.php.
Route::middleware('throttle:60,1')->group(function (): void {
    Route::post('/payments/gateways/{gateway}/callback', PaymentCallbackController::class)->name('payments.gateway.callback');
    Route::post('/payments/gateways/{gateway}/webhook', PaymentCallbackController::class)->name('payments.gateway.webhook');
});

// ----------------------------------------------------------------------
// HALL (EVENT SPACE) BOOKING SYSTEM - COMPLETE
// ----------------------------------------------------------------------
Route::middleware(['auth', 'permission:halls.view'])
    ->prefix('halls')
    ->name('halls.')
    ->group(function () {

        // ---- 1. PUBLIC BROWSING ----
        Route::get('/', [HallController::class, 'index'])->name('index');
        Route::get('/halls', [HallController::class, 'hallsList'])->name('halls.index');
        Route::get('/halls/{hall}', [HallController::class, 'showHall'])->name('halls.show');
        Route::get('/rooms', [HallRoomController::class, 'index'])->name('rooms.index');
        Route::get('/rooms/{room}', [HallRoomController::class, 'show'])->name('rooms.show');
        Route::get('/amenities', [HallAmenityController::class, 'index'])->name('amenities.index');

        // ---- 2. CALENDAR & AVAILABILITY ----
        Route::get('/calendar', [HallCalendarController::class, 'index'])->name('calendar.index');
        Route::get('/calendar/events', [HallCalendarController::class, 'events'])->name('calendar.events');
        Route::get('/availability', [HallCalendarController::class, 'checkAvailability'])->name('availability.check');

        // ---- 3. BOOKING CRUD (Student/Staff) ----
        Route::prefix('bookings')->name('bookings.')->group(function () {
            Route::get('/', [HallBookingController::class, 'index'])->name('index');
            Route::get('/create', [HallBookingController::class, 'create'])->middleware('permission:halls.book')->name('create');
            Route::post('/', [HallBookingController::class, 'store'])->middleware('permission:halls.book')->name('store');
            Route::get('/{booking}', [HallBookingController::class, 'show'])->name('show');
            Route::get('/{booking}/edit', [HallBookingController::class, 'edit'])->middleware('permission:halls.book')->name('edit');
            Route::put('/{booking}', [HallBookingController::class, 'update'])->middleware('permission:halls.book')->name('update');
            Route::delete('/{booking}', [HallBookingController::class, 'destroy'])->middleware('permission:halls.book')->name('destroy');
            Route::post('/{booking}/cancel', [HallBookingController::class, 'cancel'])->middleware('permission:halls.book')->name('cancel');

            // --- INVOICES & CONFIRMATIONS (PDF/Print) ---
            Route::get('/{booking}/invoice', [HallBookingController::class, 'invoice'])->middleware('permission:halls.payments.view')->name('invoice');
            Route::get('/{booking}/invoice/print', [HallBookingController::class, 'printInvoice'])->middleware('permission:halls.payments.view')->name('invoice.print');
            Route::get('/{booking}/invoice/pdf', [HallBookingController::class, 'invoicePdf'])->middleware('permission:halls.payments.view')->name('invoice.pdf');
            Route::get('/{booking}/confirmation', [HallBookingController::class, 'confirmation'])->name('confirmation');
            Route::get('/{booking}/confirmation/print', [HallBookingController::class, 'printConfirmation'])->name('confirmation.print');
            Route::get('/{booking}/confirmation/pdf', [HallBookingController::class, 'confirmationPdf'])->name('confirmation.pdf');

            // --- PAYMENT INTENT ---
            Route::post('/{booking}/payment-intent', [HallBookingController::class, 'paymentIntent'])->middleware('permission:payments.create')->name('payment-intent');
        });

        // ---- 4. HALL PAYMENTS & RECEIPTS ----
        Route::prefix('payments')->name('payments.')->middleware('permission:halls.payments.view')->group(function () {
            Route::get('/', [HallPaymentController::class, 'index'])->name('index');
            Route::get('/{payment}', [HallPaymentController::class, 'show'])->name('show');
            Route::get('/{payment}/receipt', [HallPaymentController::class, 'receipt'])->name('receipt');
            Route::get('/{payment}/receipt/print', [HallPaymentController::class, 'printReceipt'])->name('receipt.print');
            Route::get('/{payment}/receipt/pdf', [HallPaymentController::class, 'receiptPdf'])->name('receipt.pdf');
        });

        // ---- 5. DYNAMIC MULTI-STAGE APPROVAL (HOD > Registrar > Admin) ----
        Route::prefix('approvals')->name('approvals.')->middleware('permission:halls.approve')->group(function () {
            Route::get('/', [HallApprovalController::class, 'index'])->name('index');
            Route::get('/{booking}', [HallApprovalController::class, 'show'])->name('show');
            Route::post('/{booking}/approve', [HallApprovalController::class, 'approve'])->name('approve');
            Route::post('/{booking}/reject', [HallApprovalController::class, 'reject'])->name('reject');
        });

        // ---- 6. REPORTS & EXPORTS (Excel, CSV, PDF) ----
        Route::prefix('reports')->name('reports.')->middleware('permission:halls.reports.view')->group(function () {
            Route::get('/', [HallReportController::class, 'index'])->name('index');
            Route::get('/bookings', [HallReportController::class, 'bookings'])->name('bookings');
            Route::get('/utilization', [HallReportController::class, 'utilization'])->name('utilization');
            Route::get('/financial', [HallReportController::class, 'financial'])->name('financial');
            Route::get('/export', [HallReportController::class, 'export'])->middleware('permission:halls.reports.export')->name('export');
            Route::get('/export.xlsx', [HallReportController::class, 'exportXlsx'])->middleware('permission:halls.reports.export')->name('export.xlsx');
            Route::get('/export.csv', [HallReportController::class, 'exportCsv'])->middleware('permission:halls.reports.export')->name('export.csv');
            Route::get('/{booking}/pdf', [HallReportController::class, 'bookingPdf'])->middleware('permission:halls.reports.export')->name('booking.pdf');
        });

        // ---- 7. ADMINISTRATION (Full Management) ----
        Route::prefix('admin')->name('admin.')->middleware('permission:halls.manage')->group(function () {

            // Admin Dashboard (Stats, revenue, occupancy)
            Route::get('/dashboard', [HallAdminDashboardController::class, 'index'])->name('dashboard');

            // Halls CRUD
            Route::get('/halls', [HallController::class, 'adminIndex'])->name('halls.index');
            Route::get('/halls/create', [HallController::class, 'create'])->name('halls.create');
            Route::post('/halls', [HallController::class, 'store'])->name('halls.store');
            Route::get('/halls/{hall}/edit', [HallController::class, 'edit'])->name('halls.edit');
            Route::put('/halls/{hall}', [HallController::class, 'update'])->name('halls.update');
            Route::delete('/halls/{hall}', [HallController::class, 'destroy'])->name('halls.destroy');

            // Rooms CRUD
            Route::get('/halls/{hall}/rooms', [HallRoomController::class, 'indexForHall'])->name('halls.rooms.index');
            Route::get('/halls/{hall}/rooms/create', [HallRoomController::class, 'createForHall'])->name('halls.rooms.create');
            Route::post('/halls/{hall}/rooms', [HallRoomController::class, 'storeForHall'])->name('halls.rooms.store');
            Route::get('/rooms/{room}/edit', [HallRoomController::class, 'edit'])->name('rooms.edit');
            Route::put('/rooms/{room}', [HallRoomController::class, 'update'])->name('rooms.update');
            Route::delete('/rooms/{room}', [HallRoomController::class, 'destroy'])->name('rooms.destroy');

            // Amenities CRUD
            Route::get('/amenities', [HallAmenityController::class, 'adminIndex'])->name('amenities.index');
            Route::post('/amenities', [HallAmenityController::class, 'store'])->name('amenities.store');
            Route::put('/amenities/{amenity}', [HallAmenityController::class, 'update'])->name('amenities.update');
            Route::delete('/amenities/{amenity}', [HallAmenityController::class, 'destroy'])->name('amenities.destroy');

            // PRICING / FEE CONFIGURATION (Like Hostel Charges)
            Route::get('/pricing', [HallPricingController::class, 'index'])->name('pricing.index');
            Route::post('/pricing', [HallPricingController::class, 'store'])->name('pricing.store');
            Route::put('/pricing/{pricing}', [HallPricingController::class, 'update'])->name('pricing.update');
            Route::delete('/pricing/{pricing}', [HallPricingController::class, 'destroy'])->name('pricing.destroy');

            // FINANCE RECONCILIATION (Link to central Finance module)
            Route::get('/payments/reconciliation', [HallPaymentReconciliationController::class, 'index'])->name('payments.reconciliation');
            Route::post('/payments/{payment}/reconcile', [HallPaymentReconciliationController::class, 'reconcile'])->name('payments.reconcile');

            // System Settings
            Route::get('/settings', [HallSettingsController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [HallSettingsController::class, 'update'])->name('settings.update');

            // Dynamic Approval Flow (DB Driven)
            Route::get('/approval-flows', [HallApprovalFlowController::class, 'index'])->name('approval-flows.index');
            Route::post('/approval-flows', [HallApprovalFlowController::class, 'store'])->name('approval-flows.store');
            Route::put('/approval-flows/{flow}', [HallApprovalFlowController::class, 'update'])->name('approval-flows.update');
            Route::delete('/approval-flows/{flow}', [HallApprovalFlowController::class, 'destroy'])->name('approval-flows.destroy');
        });

        // ---- 8. EXTERNAL WEBHOOK (No Auth) ----
        Route::post('/webhooks/{gateway}', [HallPaymentWebhookController::class, 'handle'])
            ->name('webhook')->withoutMiddleware(['auth', 'permission:halls.view']);
    });