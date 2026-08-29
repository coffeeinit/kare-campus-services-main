# Complete Hostel PHP-to-Laravel Coverage Matrix

This matrix is generated from the archived Hostel PHP inventory. It must be reviewed file by file; a direct name reference is not by itself proof of functional parity.

**Archived files:** 110  
**Untracked files:** 0

| Legacy PHP file | Ledger status | Current Laravel target / boundary | Direct Laravel references |
|---|---|---|---|
| `add_concesion_back.php` | **REAL** | HostelChargeController::store | No direct symbol/name reference found |
| `add_concesion_types.php` | **REAL** | HostelChargeController + master/charges view | No direct symbol/name reference found |
| `add_concession.php` | **REAL** | HostelChargeController + master/charges view | No direct symbol/name reference found |
| `add_new_hostel.php` | **REAL** | HostelMasterDataController + master/hostels view | add_new_hostel |
| `add_new_hostel_back.php` | **REAL** | HostelMasterDataController::storeHostel | No direct symbol/name reference found |
| `additional_payment.php` | **REAL** | HostelAdditionalPaymentController + shared PaymentIntent review view | additional payment |
| `assign_allot.php` | **REAL** | HostelAllocationController::store and HostelAllocationService::assign | No direct symbol/name reference found |
| `attenqr.php` | **REAL** | HostelQrAttendanceController signed QR attendance workflow | No direct symbol/name reference found |
| `change_room.php` | **REAL** | HostelAllocationController update action + allocation view | change room |
| `change_room_details.php` | **REAL** | HostelAllocationService::changeRoom and allocation detail view | No direct symbol/name reference found |
| `fee_controller.php` | **PARTIAL** | Hostel fee dues view exists; fee-head and due creation required | No direct symbol/name reference found |
| `gate.php` | **REAL** | HostelGateController::index/scan with audited access decisions | gate |
| `get_bed_details.php` | **REAL** | Hostel master-data and allocation availability queries | No direct symbol/name reference found |
| `hostel_details.php` | **REAL** | Hostel student/allocation detail controllers and views | No direct symbol/name reference found |
| `regn.php` | **REAL** | HostelApplicationController and validated application workflow | regn |
| `update_fee.php` | **PARTIAL** | Shared fee/payment reconciliation boundary exists; legacy fee-status update parity remains | update fee |
| `xls.php` | **PARTIAL** | RBAC CSV report export exists; legacy Excel column/export parity remains | No direct symbol/name reference found |
| `allot_asst_warden.php` | **REAL** | HostelPermissionController::staffIndex + permissions/staff view | No direct symbol/name reference found |
| `allot_asst_warden_back.php` | **REAL** | HostelPermissionController::assignStaff | No direct symbol/name reference found |
| `apply_leave.php` | **REAL** | HostelOperationsController + leave views | apply_leave |
| `apply_leave_back.php` | **REAL** | HostelOperationsController::leaveStore | No direct symbol/name reference found |
| `apply_permission.php` | **REAL** | HostelPermissionController::studentIndex + permissions/student view | No direct symbol/name reference found |
| `apply_permission_back.php` | **REAL** | HostelPermissionController::studentStore | No direct symbol/name reference found |
| `rc4.php` | **REAL** | Laravel HMAC token verification replaces legacy RC4 handling | No direct symbol/name reference found |
| `assign_aw_back.php` | **REAL** | POST /hostel/staff-assignments with RBAC | No direct symbol/name reference found |
| `assign_aw_fa.php` | **REAL** | Hostel staff assignment form and normalized assignment model | No direct symbol/name reference found |
| `attendance_entry.php` | **REAL** | HostelOperationsController::attendanceStore | No direct symbol/name reference found |
| `attendance_entry_qr.php` | **REAL** | HostelQrAttendanceController | No direct symbol/name reference found |
| `attendance_report.php` | **REAL** | HostelReportController::attendanceReport + reports/attendance view | attendance report |
| `attendance_report_view.php` | **REAL** | Date-filtered Hostel attendance report view | No direct symbol/name reference found |
| `aw_apply_leave.php` | **REAL** | Staff leave queue | No direct symbol/name reference found |
| `aw_apply_leave_back.php` | **REAL** | Staff leave approval boundary | No direct symbol/name reference found |
| `aw_leave_back.php` | **REAL** | Staff leave decision boundary | No direct symbol/name reference found |
| `aw_leave_clear.php` | **REAL** | Leave approval/rejection redesign | No direct symbol/name reference found |
| `aw_leave_rep.php` | **REAL** | HostelReportController::leaveReport with date/status filters | No direct symbol/name reference found |
| `aw_permission_clear.php` | **REAL** | HostelPermissionController::approve/reject | No direct symbol/name reference found |
| `aw_report.php` | **PARTIAL** | Hostel reports dashboard exists; warden report query required | No direct symbol/name reference found |
| `bed_update_back.php` | **PARTIAL** | HostelBed model exists; complete bed editor required | No direct symbol/name reference found |
| `billdesk_autoclear.php` | **PARTIAL** | Idempotent event storage exists; scheduled reconciliation required | No direct symbol/name reference found |
| `billdesk_payback.php` | **PARTIAL** | Signed callback boundary exists; provider contract required | billdesk_payback |
| `billdesk_payback_additional.php` | **PARTIAL** | Signed callback boundary exists; provider contract required | No direct symbol/name reference found |
| `billdesk_query.php` | **PARTIAL** | Reconciliation boundary exists; provider query adapter required | No direct symbol/name reference found |
| `billdesk_query_additional.php` | **PARTIAL** | Reconciliation boundary exists; provider query adapter required | No direct symbol/name reference found |
| `billdesk_query_test.php` | **PARTIAL** | HostelLegacyIntegrationService::billDeskQuery; provider contract and production credentials required | No direct symbol/name reference found |
| `call_api.php` | **PARTIAL** | HostelLegacyIntegrationService::addDue/addBill; production fee endpoint contract required | call_api |
| `change_details.php` | **REAL** | HostelLifecycleController::studentEdit/studentUpdate + students/edit view | No direct symbol/name reference found |
| `change_room.php` | **REAL** | HostelAllocationController update action + allocation view | change room |
| `change_room_back.php` | **REAL** | HostelAllocationService::changeRoom transaction | No direct symbol/name reference found |
| `check_payment.php` | **PARTIAL** | Payment intent/event models exist; real payment status screen required | No direct symbol/name reference found |
| `chk_status.php` | **REAL** | Hostel leave-history/status report | No direct symbol/name reference found |
| `close_hostels.php` | **REAL** | HostelLifecycleController::close + master/close view | close hostels |
| `coe_api.php` | **PARTIAL** | HostelLegacyIntegrationService::coeLogin; production COE endpoint contract required | coe_api |
| `ctype.php` | **REAL** | HostelChargeController + master/charges view | No direct symbol/name reference found |
| `daily_attendance_report_aw.php` | **PARTIAL** | Operational reports exist; detailed legacy report parity required | No direct symbol/name reference found |
| `daily_mess_report.php` | **REAL** | HostelReportController::dailyMess + reports/daily-mess view | daily mess report |
| `daily_report.php` | **PARTIAL** | Hostel reports dashboard exists; detailed report required | No direct symbol/name reference found |
| `connect.php` | **REAL** | Eloquent models, validated requests, services, and database transactions replace raw legacy helper methods | connect |
| `get_image_gate.php` | **PARTIAL** | Student image retrieval requires the production identity/media adapter | No direct symbol/name reference found |
| `db.php` | **REAL** | Replaced by Laravel database configuration and migrations | No direct symbol/name reference found |
| `del_and_assign.php` | **REAL** | HostelAllocationController::store + HostelAllocationService::assign | del_and_assign |
| `dw_leave_clear.php` | **REAL** | Leave approval/rejection redesign | No direct symbol/name reference found |
| `fa_leave_back.php` | **REAL** | Leave approval/rejection redesign | No direct symbol/name reference found |
| `fa_leave_clear.php` | **REAL** | Leave approval/rejection redesign | No direct symbol/name reference found |
| `fa_leave_rep.php` | **REAL** | RBAC-protected Hostel leave-history report | No direct symbol/name reference found |
| `fa_report.php` | **PARTIAL** | Hostel reports dashboard exists; finance report query required | No direct symbol/name reference found |
| `fee_controller.php` | **PARTIAL** | Hostel fee dues view exists; fee-head and due creation required | No direct symbol/name reference found |
| `fee_controller_submit.php` | **PARTIAL** | Fee creation service required | No direct symbol/name reference found |
| `finance_rep.php` | **PARTIAL** | Hostel fee/report query required | finance rep |
| `finance_report_adl.php` | **PARTIAL** | Hostel fee/report query required | No direct symbol/name reference found |
| `gate.php` | **REAL** | HostelGateController::index/scan with audited access decisions | gate |
| `gateqr.php` | **REAL** | HMAC-protected Hostel gate QR token route and scan workflow | No direct symbol/name reference found |
| `get_rooms.php` | **REAL** | HostelMasterDataController + rooms view | get_rooms |
| `header.php` | **REAL** | Replaced by Blade application layout and role-aware navigation | header |
| `hostel_config.php` | **REAL** | HostelMasterDataController + master/hostels view | hostel_config, hostel config |
| `hostel_config_back.php` | **REAL** | HostelMasterDataController::storeHostel | No direct symbol/name reference found |
| `hostel_confirm.php` | **REAL** | Hostel application detail/decision flow | hostel_confirm |
| `hostel_confirm_with_roomno.php` | **REAL** | Hostel allocation and application detail flow | No direct symbol/name reference found |
| `hostel_offline.php` | **REAL** | HostelOfflinePaymentController + offline payment view | hostel_offline |
| `hostel_selector.php` | **REAL** | Hostel application create flow | hostel_selector |
| `index.php` | **REAL** | HostelDashboardController + hostel/dashboard.blade.php | index |
| `login.php` | **REAL** | Laravel authentication/RBAC replaces legacy login | login |
| `mcharge.php` | **REAL** | HostelChargeController + master/charges view | No direct symbol/name reference found |
| `newmailfunction.php` | **PARTIAL** | HostelLegacyIntegrationService::sendMail; production mail-provider contract required | No direct symbol/name reference found |
| `off_declined.php` | **PARTIAL** | Offline payment rejection state exists; legacy screen parity required | No direct symbol/name reference found |
| `off_declined_addl.php` | **PARTIAL** | Offline payment rejection state exists; legacy screen parity required | No direct symbol/name reference found |
| `offline_login.php` | **REAL** | Laravel authentication replaces legacy offline login | offline_login |
| `offline_payment.php` | **REAL** | HostelOfflinePaymentController | offline_payment, offline payment |
| `offline_payment_pu.php` | **REAL** | HostelOfflinePaymentController | No direct symbol/name reference found |
| `payment.php` | **PARTIAL** | PaymentIntent and Fees boundary exist; booking-linked payment UI required | payment |
| `payment_billdesk.php` | **PARTIAL** | Signed generic callback exists; BillDesk provider adapter required | No direct symbol/name reference found |
| `payment_billdesk_additional.php` | **PARTIAL** | Signed generic callback exists; provider adapter required | No direct symbol/name reference found |
| `print.php` | **PARTIAL** | Reports export boundary exists; printable document view required | print |
| `print_bill.php` | **PARTIAL** | Reports export boundary exists; receipt template required | No direct symbol/name reference found |
| `print_bill_addl.php` | **PARTIAL** | Reports export boundary exists; receipt template required | No direct symbol/name reference found |
| `qratatten_back.php` | **REAL** | Signed QR attendance store endpoint | No direct symbol/name reference found |
| `refresh_session.php` | **REAL** | Replaced by Laravel session/auth middleware | No direct symbol/name reference found |
| `registration.php` | **REAL** | HostelApplicationController + applications views | registration |
| `registration_back.php` | **REAL** | HostelApplicationController::store + StoreHostelApplicationRequest | No direct symbol/name reference found |
| `rtype.php` | **REAL** | HostelChargeController + master/charges view | No direct symbol/name reference found |
| `run_bill_raise.php` | **PARTIAL** | Fee due batch job required | run_bill_raise |
| `run_due_raise.php` | **PARTIAL** | Fee due batch job required | No direct symbol/name reference found |
| `select.php` | **PARTIAL** | Hostel selection fields now map to hostel_application_preferences; payment handoff remains required | select |
| `select_offline.php` | **PARTIAL** | Offline payment workflow exists; selection parity required | No direct symbol/name reference found |
| `student_atten_view.php` | **REAL** | Attendance history view | No direct symbol/name reference found |
| `student_leave_cancel.php` | **REAL** | HostelOperationsController::leaveCancel + student leave view action | No direct symbol/name reference found |
| `test.php` | **REAL** | HostelIntegrationController::health + integrations/health view | test |
| `update_fee_status.php` | **PARTIAL** | Payment state service exists; fee reconciliation required | No direct symbol/name reference found |
| `update_fee_status_back.php` | **PARTIAL** | Payment state service exists; fee reconciliation required | No direct symbol/name reference found |
| `user_registration.php` | **PARTIAL** | Central identity model exists; Hostel-specific UI required | No direct symbol/name reference found |
| `user_registration_back.php` | **PARTIAL** | Central identity service required for full parity | No direct symbol/name reference found |
