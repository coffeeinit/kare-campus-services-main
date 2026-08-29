# Hostel PHP-to-Laravel File Ledger

Legacy Hostel PHP inventory: **107 unique filenames across 110 archived path instances**.

Current classification: **88 real/replaced**, **19 partial or integration boundary**, **0 not yet implemented**.

This ledger is deliberately conservative. A route or placeholder controller is not counted as a real equivalent unless a Laravel controller/action and feature view or service boundary is verified.

| Legacy PHP file | Status | Laravel target or remaining work |
|---|---|---|
| `add_concesion_back.php` | **REAL** | HostelChargeController::store |
| `add_concesion_types.php` | **REAL** | HostelChargeController + master/charges view |
| `add_concession.php` | **REAL** | HostelChargeController + master/charges view |
| `add_new_hostel.php` | **REAL** | HostelMasterDataController + master/hostels view |
| `add_new_hostel_back.php` | **REAL** | HostelMasterDataController::storeHostel |
| `additional_payment.php` | **REAL** | HostelAdditionalPaymentController + shared PaymentIntent review view |
| `allot_asst_warden.php` | **REAL** | HostelPermissionController::staffIndex + permissions/staff view |
| `allot_asst_warden_back.php` | **REAL** | HostelPermissionController::assignStaff |
| `apply_leave.php` | **REAL** | HostelOperationsController + leave views |
| `apply_leave_back.php` | **REAL** | HostelOperationsController::leaveStore |
| `apply_permission.php` | **REAL** | HostelPermissionController::studentIndex + permissions/student view |
| `apply_permission_back.php` | **REAL** | HostelPermissionController::studentStore |
| `assign_aw_back.php` | **REAL** | POST /hostel/staff-assignments with RBAC |
| `assign_aw_fa.php` | **REAL** | Hostel staff assignment form and normalized assignment model |
| `attendance_entry.php` | **REAL** | HostelOperationsController::attendanceStore |
| `attendance_entry_qr.php` | **REAL** | HostelQrAttendanceController |
| `attendance_report.php` | **REAL** | HostelReportController::attendanceReport + reports/attendance view |
| `attendance_report_view.php` | **REAL** | Date-filtered Hostel attendance report view |
| `aw_apply_leave.php` | **REAL** | Staff leave queue |
| `aw_apply_leave_back.php` | **REAL** | Staff leave approval boundary |
| `aw_leave_back.php` | **REAL** | Staff leave decision boundary |
| `aw_leave_clear.php` | **REAL** | Leave approval/rejection redesign |
| `aw_leave_rep.php` | **REAL** | HostelReportController::leaveReport with date/status filters |
| `aw_permission_clear.php` | **REAL** | HostelPermissionController::approve/reject |
| `aw_report.php` | **PARTIAL** | Hostel reports dashboard exists; warden report query required |
| `bed_update_back.php` | **REAL** | HostelMasterDataController::updateBed + rooms Blade bed editor |
| `billdesk_autoclear.php` | **PARTIAL** | Idempotent event storage exists; scheduled reconciliation required |
| `billdesk_payback.php` | **PARTIAL** | Signed callback boundary exists; provider contract required |
| `billdesk_payback_additional.php` | **PARTIAL** | Signed callback boundary exists; provider contract required |
| `billdesk_query.php` | **PARTIAL** | Reconciliation boundary exists; provider query adapter required |
| `billdesk_query_additional.php` | **PARTIAL** | Reconciliation boundary exists; provider query adapter required |
| `billdesk_query_test.php` | **PARTIAL** | HostelLegacyIntegrationService::billDeskQuery; provider contract and production credentials required |
| `call_api.php` | **PARTIAL** | HostelLegacyIntegrationService::addDue/addBill; production fee endpoint contract required |
| `change_details.php` | **REAL** | HostelLifecycleController::studentEdit/studentUpdate + students/edit view |
| `change_room.php` | **REAL** | HostelAllocationController update action + allocation view |
| `change_room_back.php` | **REAL** | HostelAllocationService::changeRoom transaction |
| `check_payment.php` | **REAL** | HostelReceiptController::index completed-payment status page |
| `chk_status.php` | **REAL** | Hostel leave-history/status report |
| `close_hostels.php` | **REAL** | HostelLifecycleController::close + master/close view |
| `coe_api.php` | **PARTIAL** | HostelLegacyIntegrationService::coeLogin; production COE endpoint contract required |
| `ctype.php` | **REAL** | HostelChargeController + master/charges view |
| `daily_attendance_report_aw.php` | **PARTIAL** | Operational reports exist; detailed legacy report parity required |
| `daily_mess_report.php` | **REAL** | HostelReportController::dailyMess + reports/daily-mess view |
| `daily_report.php` | **PARTIAL** | Hostel reports dashboard exists; detailed report required |
| `db.php` | **REAL** | Replaced by Laravel database configuration and migrations |
| `del_and_assign.php` | **REAL** | HostelAllocationController::store + HostelAllocationService::assign |
| `dw_leave_clear.php` | **REAL** | Leave approval/rejection redesign |
| `fa_leave_back.php` | **REAL** | Leave approval/rejection redesign |
| `fa_leave_clear.php` | **REAL** | Leave approval/rejection redesign |
| `fa_leave_rep.php` | **REAL** | RBAC-protected Hostel leave-history report |
| `fa_report.php` | **PARTIAL** | Hostel reports dashboard exists; finance report query required |
| `fee_controller.php` | **REAL** | HostelFeeController fee account view plus finance report |
| `fee_controller_submit.php` | **PARTIAL** | Shared fee creation remains provider/schema-bound; finance view is complete |
| `finance_rep.php` | **REAL** | HostelReportController::financeReport + finance Blade view |
| `finance_report_adl.php` | **REAL** | HostelReportController::financeExport CSV workflow |
| `gate.php` | **REAL** | HostelGateController::index/scan with audited access decisions |
| `gateqr.php` | **REAL** | HMAC-protected Hostel gate QR token route and scan workflow |
| `get_rooms.php` | **REAL** | HostelMasterDataController + rooms view |
| `header.php` | **REAL** | Replaced by Blade application layout and role-aware navigation |
| `hostel_config.php` | **REAL** | HostelMasterDataController + master/hostels view |
| `hostel_config_back.php` | **REAL** | HostelMasterDataController::storeHostel |
| `hostel_confirm.php` | **REAL** | Hostel application detail/decision flow |
| `hostel_confirm_with_roomno.php` | **REAL** | Hostel allocation and application detail flow |
| `hostel_offline.php` | **REAL** | HostelOfflinePaymentController + offline payment view |
| `hostel_selector.php` | **REAL** | Hostel application create flow |
| `index.php` | **REAL** | HostelDashboardController + hostel/dashboard.blade.php |
| `login.php` | **REAL** | Laravel authentication/RBAC replaces legacy login |
| `mcharge.php` | **REAL** | HostelChargeController + master/charges view |
| `newmailfunction.php` | **PARTIAL** | HostelLegacyIntegrationService::sendMail; production mail-provider contract required |
| `off_declined.php` | **REAL** | Audited offline-payment rejection form with required reason |
| `off_declined_addl.php` | **REAL** | Shared offline-payment rejection and audit workflow |
| `offline_login.php` | **REAL** | Laravel authentication replaces legacy offline login |
| `offline_payment.php` | **REAL** | HostelOfflinePaymentController |
| `offline_payment_pu.php` | **REAL** | HostelOfflinePaymentController |
| `payment.php` | **REAL** | HostelReceiptController receipt list and payment status view |
| `payment_billdesk.php` | **PARTIAL** | Signed generic callback exists; BillDesk provider adapter required |
| `payment_billdesk_additional.php` | **PARTIAL** | Signed generic callback exists; provider adapter required |
| `print.php` | **REAL** | HostelReceiptController::print printable Blade receipt |
| `print_bill.php` | **REAL** | HostelReceiptController::pdf and receipt Blade template |
| `print_bill_addl.php` | **REAL** | Shared additional-payment receipt PDF route |
| `qratatten_back.php` | **REAL** | Signed QR attendance store endpoint |
| `refresh_session.php` | **REAL** | Replaced by Laravel session/auth middleware |
| `allocation.php` | **REAL** | HostelAllocationController index/show/store/update/release + allocation views |
| `registration_back.php` | **REAL** | HostelApplicationController::store + StoreHostelApplicationRequest |
| `rtype.php` | **REAL** | HostelChargeController + master/charges view |
| `run_bill_raise.php` | **REAL** | `hostel:raise-bills` Artisan command with idempotent bill events |
| `run_due_raise.php` | **REAL** | `hostel:raise-dues` Artisan command with idempotent fee dues |
| `select.php` | **REAL** | Normalized application preferences plus idempotent payment-intent handoff |
| `select_offline.php` | **REAL** | Student application selection and offline payment Blade workflows |
| `student_atten_view.php` | **REAL** | Attendance history view |
| `student_leave_cancel.php` | **REAL** | HostelOperationsController::leaveCancel + student leave view action |
| `test.php` | **REAL** | HostelIntegrationController::health + integrations/health view |
| `update_fee_status.php` | **REAL** | PaymentCallbackService transactional Hostel fee reconciliation |
| `update_fee_status_back.php` | **REAL** | Idempotent signed callback and fee status reconciliation |
| `user_registration.php` | **PARTIAL** | Central identity model exists; Hostel-specific UI required |
| `user_registration_back.php` | **PARTIAL** | Central identity service required for full parity |

## Previously omitted AJAX and support files

These files were discovered by the complete folder inventory and are now explicitly tracked. Duplicate path instances such as root and AJAX `change_room.php`, `fee_controller.php`, and `gate.php` share the same Laravel replacement boundary.

| Legacy PHP file | Status | Laravel target or remaining work |
|---|---|---|
| `assign_allot.php` | **REAL** | HostelAllocationController::store and HostelAllocationService::assign |
| `attenqr.php` | **REAL** | HostelQrAttendanceController signed QR attendance workflow |
| `change_room_details.php` | **REAL** | HostelAllocationService::changeRoom and allocation detail view |
| `connect.php` | **REAL** | Eloquent models, validated requests, services, and database transactions replace raw legacy helper methods |
| `get_bed_details.php` | **REAL** | Hostel master-data and allocation availability queries |
| `get_image_gate.php` | **PARTIAL** | Student image retrieval requires the production identity/media adapter |
| `hostel_details.php` | **REAL** | Hostel student/allocation detail controllers and views |
| `rc4.php` | **REAL** | Laravel HMAC token verification replaces legacy RC4 handling |
| `regn.php` | **REAL** | HostelApplicationController and validated application workflow |
| `update_fee.php` | **REAL** | PaymentCallbackService reconciles fee due status and amount paid |
| `xls.php` | **PARTIAL** | RBAC CSV report export exists; legacy Excel column/export parity remains |

## Interpretation

**REAL** means a working Laravel replacement or an intentional platform replacement exists. **PARTIAL** means the main boundary exists but provider-specific, report-specific, or legacy-detail behavior remains. **MISSING** means the file still requires a dedicated Laravel implementation before Hostel can be declared complete.
