# Complete Hostel PHP Inventory

This inventory is generated from the archived Hostel source. Transport files are excluded.

**Archived Hostel PHP path instances:** 110

| Source path | File | Lines | Functions | Forms | Includes | SQL | External calls |
|---|---|---:|---|---:|---|---|---|
| `hostels.kalasalingam.ac.in/add_concesion_back.php` | `add_concesion_back.php` | 38 | — | 0 | database/connect.php | insert | no |
| `hostels.kalasalingam.ac.in/add_concesion_types.php` | `add_concesion_types.php` | 22 | — | 0 | database/connect.php | insert | no |
| `hostels.kalasalingam.ac.in/add_concession.php` | `add_concession.php` | 189 | fnload | 2 | header.php, database/connect.php, concession.php, jscript_core.php, footer.php | Update, select | no |
| `hostels.kalasalingam.ac.in/add_new_hostel.php` | `add_new_hostel.php` | 116 | update | 1 | header.php, jscript_core.php, footer.php | update | no |
| `hostels.kalasalingam.ac.in/add_new_hostel_back.php` | `add_new_hostel_back.php` | 56 | — | 0 | database/connect.php | insert | no |
| `hostels.kalasalingam.ac.in/additional_payment.php` | `additional_payment.php` | 241 | fnload, Accept, Decline | 0 | header.php, database/connect.php, jscript_core.php, footer.php | select | no |
| `hostels.kalasalingam.ac.in/ajax/assign_allot.php` | `assign_allot.php` | 24 | — | 0 | ../database/connect.php | update | no |
| `hostels.kalasalingam.ac.in/ajax/attenqr.php` | `attenqr.php` | 113 | — | 1 | ../database/connect.php, ../database/get_image_gate.php | — | no |
| `hostels.kalasalingam.ac.in/ajax/change_room.php` | `change_room.php` | 158 | — | 1 | ../database/connect.php, ../database/connect.php, ../database/connect.php | Select, select | no |
| `hostels.kalasalingam.ac.in/ajax/change_room_details.php` | `change_room_details.php` | 85 | — | 0 | ../database/connect.php | — | no |
| `hostels.kalasalingam.ac.in/ajax/fee_controller.php` | `fee_controller.php` | 154 | — | 1 | ../database/connect.php, ../database/connect.php | Update, insert, select | no |
| `hostels.kalasalingam.ac.in/ajax/gate.php` | `gate.php` | 86 | — | 0 | ../database/connect.php, ../database/get_image_gate.php, ../database/get_image_local.php | — | no |
| `hostels.kalasalingam.ac.in/ajax/get_bed_details.php` | `get_bed_details.php` | 150 | — | 0 | ../database/connect.php | Update, select | no |
| `hostels.kalasalingam.ac.in/ajax/hostel_details.php` | `hostel_details.php` | 185 | — | 0 | ../database/connect.php | SELECT | no |
| `hostels.kalasalingam.ac.in/ajax/regn.php` | `regn.php` | 357 | del | 0 | ../database/connect.php, ../atom_chk.php, ../atom_chk.php | select | no |
| `hostels.kalasalingam.ac.in/ajax/update_fee.php` | `update_fee.php` | 431 | del | 1 | ../database/connect.php, ../atom_chk.php, ../atom_chk.php | Update, select | no |
| `hostels.kalasalingam.ac.in/ajax/xls.php` | `xls.php` | 114 | — | 0 | ../db.php, ../database/connect.php | SELECT, select | no |
| `hostels.kalasalingam.ac.in/allot_asst_warden.php` | `allot_asst_warden.php` | 240 | fnload, update | 1 | header.php, jscript_core.php, footer.php | Select, select, update | no |
| `hostels.kalasalingam.ac.in/allot_asst_warden_back.php` | `allot_asst_warden_back.php` | 50 | — | 0 | database/connect.php | update | no |
| `hostels.kalasalingam.ac.in/apply_leave.php` | `apply_leave.php` | 405 | fnload, cancel_leave, chk, validate_date | 2 | header.php, database/connect.php, jscript_core.php, footer.php | SELECT, Update, select | no |
| `hostels.kalasalingam.ac.in/apply_leave_back.php` | `apply_leave_back.php` | 145 | — | 0 | database/connect.php, newmailfunction.php, sendmail.php | — | yes |
| `hostels.kalasalingam.ac.in/apply_permission.php` | `apply_permission.php` | 407 | fnload, cancel_leave, chk, validate_date | 2 | header.php, database/connect.php, jscript_core.php, footer.php | SELECT, Update, select | no |
| `hostels.kalasalingam.ac.in/apply_permission_back.php` | `apply_permission_back.php` | 127 | — | 0 | database/connect.php, newmailfunction.php | — | yes |
| `hostels.kalasalingam.ac.in/assets/rc4.php` | `rc4.php` | 84 | rc4 | 0 | — | — | no |
| `hostels.kalasalingam.ac.in/assign_aw_back.php` | `assign_aw_back.php` | 151 | — | 0 | database/connect.php | insert | no |
| `hostels.kalasalingam.ac.in/assign_aw_fa.php` | `assign_aw_fa.php` | 210 | fnload, upload_excel, checkStatus, update | 2 | header.php, jscript_core.php, footer.php | Update, update | no |
| `hostels.kalasalingam.ac.in/attendance_entry.php` | `attendance_entry.php` | 207 | fnload, submit_data, change | 1 | header.php, database/connect.php, jscript_core.php, footer.php | select | no |
| `hostels.kalasalingam.ac.in/attendance_entry_qr.php` | `attendance_entry_qr.php` | 132 | fnload, onScanSuccess, onScanFailure, getdata | 0 | header.php, database/connect.php, jscript_core.php, footer.php | — | no |
| `hostels.kalasalingam.ac.in/attendance_report.php` | `attendance_report.php` | 145 | fnload | 1 | header.php, database/connect.php, jscript_core.php, footer.php | Select, select | no |
| `hostels.kalasalingam.ac.in/attendance_report_view.php` | `attendance_report_view.php` | 451 | — | 0 | database/connect.php, fpdf/fpdf.php, database/connect.php, database/connect.php | SELECT, select | no |
| `hostels.kalasalingam.ac.in/aw_apply_leave.php` | `aw_apply_leave.php` | 371 | fnload, cancel_leave, chk, validate_date, validateInput | 2 | header.php, database/connect.php, jscript_core.php, footer.php | Update, select | no |
| `hostels.kalasalingam.ac.in/aw_apply_leave_back.php` | `aw_apply_leave_back.php` | 144 | — | 0 | database/connect.php, newmailfunction.php, sendmail.php | — | yes |
| `hostels.kalasalingam.ac.in/aw_leave_back.php` | `aw_leave_back.php` | 47 | — | 0 | database/connect.php | update | no |
| `hostels.kalasalingam.ac.in/aw_leave_clear.php` | `aw_leave_clear.php` | 480 | fnload, locktextbox, change | 1 | header.php, database/connect.php, jscript_core.php, footer.php | SELECT, Select, select | no |
| `hostels.kalasalingam.ac.in/aw_leave_rep.php` | `aw_leave_rep.php` | 163 | fnload, leave_rep | 2 | header.php, assets/rc4.php, database/connect.php, jscript_core.php, footer.php | — | no |
| `hostels.kalasalingam.ac.in/aw_permission_clear.php` | `aw_permission_clear.php` | 414 | fnload, change | 1 | header.php, database/connect.php, jscript_core.php, footer.php | SELECT, Select, select | no |
| `hostels.kalasalingam.ac.in/aw_report.php` | `aw_report.php` | 262 | — | 1 | database/connect.php | SELECT, select | no |
| `hostels.kalasalingam.ac.in/bed_update_back.php` | `bed_update_back.php` | 80 | — | 0 | database/connect.php | Update, update | no |
| `hostels.kalasalingam.ac.in/billdesk_autoclear.php` | `billdesk_autoclear.php` | 86 | — | 0 | database/connect.php, billdesk_clear_query.php | Update | no |
| `hostels.kalasalingam.ac.in/billdesk_payback.php` | `billdesk_payback.php` | 254 | — | 0 | database/connect.php, call_api.php | select, update | no |
| `hostels.kalasalingam.ac.in/billdesk_payback_additional.php` | `billdesk_payback_additional.php` | 222 | — | 0 | database/connect.php, call_api.php | update | no |
| `hostels.kalasalingam.ac.in/billdesk_query.php` | `billdesk_query.php` | 216 | billdesk, call_billDesk, update_billdesk | 0 | database/connect.php, call_api.php | select, update | yes |
| `hostels.kalasalingam.ac.in/billdesk_query_additional.php` | `billdesk_query_additional.php` | 186 | billdesk, call_billDesk, update_billdesk | 0 | database/connect.php, call_api.php | update | yes |
| `hostels.kalasalingam.ac.in/billdesk_query_test.php` | `billdesk_query_test.php` | 178 | billdesk, call_billDesk, update_billdesk | 0 | database/connect.php, sis_bill.php | select, update | yes |
| `hostels.kalasalingam.ac.in/call_api.php` | `call_api.php` | 100 | add_due_kare, add_bill_kare | 0 | — | — | yes |
| `hostels.kalasalingam.ac.in/change_details.php` | `change_details.php` | 202 | fnload | 2 | header.php, database/connect.php, jscript_core.php, footer.php | Update, select, update | no |
| `hostels.kalasalingam.ac.in/change_room.php` | `change_room.php` | 218 | fnload, get_details, get_r_type, get_r_no, submit_room | 0 | header.php, database/connect.php, jscript_core.php, footer.php | — | no |
| `hostels.kalasalingam.ac.in/change_room_back.php` | `change_room_back.php` | 65 | — | 0 | database/connect.php, call_api.php | update | no |
| `hostels.kalasalingam.ac.in/check_payment.php` | `check_payment.php` | 298 | check_fee_mismatch, generate_payment, pay_option_change | 1 | database/connect.php, database/connect.php, billdesk_query_additional.php | Update, select | no |
| `hostels.kalasalingam.ac.in/chk_status.php` | `chk_status.php` | 141 | fnload, doupdate, leave_rep | 2 | header.php, jscript_core.php, footer.php | — | no |
| `hostels.kalasalingam.ac.in/close_hostels.php` | `close_hostels.php` | 172 | fnload | 1 | database/connect.php, header.php, jscript_core.php, footer.php | Select, select, update | no |
| `hostels.kalasalingam.ac.in/coe_api.php` | `coe_api.php` | 93 | coe_login | 0 | database/connect.php | — | no |
| `hostels.kalasalingam.ac.in/ctype.php` | `ctype.php` | 67 | — | 0 | database/connect.php, hostel_selector.php | Select | no |
| `hostels.kalasalingam.ac.in/daily_attendance_report_aw.php` | `daily_attendance_report_aw.php` | 295 | fnload, get_room, hostel_detailed, hostels | 1 | header.php, db.php, db.php, jscript_core.php, footer.php | SELECT, select | no |
| `hostels.kalasalingam.ac.in/daily_mess_report.php` | `daily_mess_report.php` | 198 | — | 0 | database/connect.php | select | no |
| `hostels.kalasalingam.ac.in/daily_report.php` | `daily_report.php` | 109 | fnload | 1 | header.php, database/connect.php, jscript_core.php, footer.php | — | no |
| `hostels.kalasalingam.ac.in/database/connect.php` | `connect.php` | 749 | connect, getloginvar, rawquery, next_appl_no, sp_exec_allot, mquery, mquery_group, squery, insert_select, insert, update, sidupdate, update2, insert_new, delete, changepassword, execproc, execproc_grade, beginTransaction, commit, rawexereturnid, rawexe, insert_new_return_id, insertreturnid, fetchdata, fetchdata1, fetchdata2, fetchdata3, next_bill_no | 0 | — | INSERT, SELECT, UPDATE, delete, insert, update | no |
| `hostels.kalasalingam.ac.in/database/get_image_gate.php` | `get_image_gate.php` | 63 | connect, get_image, get_image_atten | 0 | — | SELECT | no |
| `hostels.kalasalingam.ac.in/db.php` | `db.php` | 27 | — | 0 | — | — | no |
| `hostels.kalasalingam.ac.in/del_and_assign.php` | `del_and_assign.php` | 307 | fnload, getState, chk, get, doupdate, doupdate2, myfn, myfn2, change | 1 | header.php, jscript_core.php, footer.php | Delete, Select, delete, select | no |
| `hostels.kalasalingam.ac.in/dw_leave_clear.php` | `dw_leave_clear.php` | 349 | fnload, change | 1 | header.php, database/connect.php, jscript_core.php, footer.php | SELECT, Select, select | no |
| `hostels.kalasalingam.ac.in/fa_leave_back.php` | `fa_leave_back.php` | 56 | — | 0 | database/connect.php | update | no |
| `hostels.kalasalingam.ac.in/fa_leave_clear.php` | `fa_leave_clear.php` | 436 | fnload, locktextbox, change | 1 | header.php, database/connect.php, jscript_core.php, footer.php | SELECT, Select, select | no |
| `hostels.kalasalingam.ac.in/fa_leave_rep.php` | `fa_leave_rep.php` | 163 | fnload, leave_rep | 2 | header.php, assets/rc4.php, database/connect.php, jscript_core.php, footer.php | — | no |
| `hostels.kalasalingam.ac.in/fa_report.php` | `fa_report.php` | 261 | — | 1 | database/connect.php | SELECT, select | no |
| `hostels.kalasalingam.ac.in/fee_controller.php` | `fee_controller.php` | 250 | inst_change, update_transaction | 2 | header.php, database/connect.php, jscript_core.php, footer.php | Select, Update, select | no |
| `hostels.kalasalingam.ac.in/fee_controller_submit.php` | `fee_controller_submit.php` | 51 | — | 0 | database/connect.php | Update, update | no |
| `hostels.kalasalingam.ac.in/finance_rep.php` | `finance_rep.php` | 115 | fnload | 1 | header.php, database/connect.php, jscript_core.php, footer.php | — | no |
| `hostels.kalasalingam.ac.in/finance_report_adl.php` | `finance_report_adl.php` | 83 | — | 0 | database/connect.php | — | no |
| `hostels.kalasalingam.ac.in/gate.php` | `gate.php` | 305 | reg_focus, doupdate, getdata, openFullscreen | 1 | — | — | no |
| `hostels.kalasalingam.ac.in/gateqr.php` | `gateqr.php` | 318 | onScanSuccess, onScanFailure, reg_focus, doupdate, getdata, openFullscreen | 2 | — | — | no |
| `hostels.kalasalingam.ac.in/get_rooms.php` | `get_rooms.php` | 81 | — | 0 | database/connect.php | — | no |
| `hostels.kalasalingam.ac.in/header.php` | `header.php` | 1001 | — | 0 | database/connect.php, login.php | Update, select | no |
| `hostels.kalasalingam.ac.in/hostel_config.php` | `hostel_config.php` | 229 | fnload | 4 | header.php, database/connect.php, database/connect.php, jscript_core.php, footer.php | Select, Update, select | no |
| `hostels.kalasalingam.ac.in/hostel_config_back.php` | `hostel_config_back.php` | 94 | — | 0 | database/connect.php | insert, update | no |
| `hostels.kalasalingam.ac.in/hostel_confirm.php` | `hostel_confirm.php` | 146 | hostel_confirm | 0 | database/connect.php, call_api.php | insert, select, update | no |
| `hostels.kalasalingam.ac.in/hostel_confirm_with_roomno.php` | `hostel_confirm_with_roomno.php` | 150 | hostel_confirm | 0 | database/connect.php, call_api.php | update | no |
| `hostels.kalasalingam.ac.in/hostel_offline.php` | `hostel_offline.php` | 232 | fnload, call_reg, Accept, del_file, Decline | 0 | header.php, database/connect.php, jscript_core.php, footer.php | — | no |
| `hostels.kalasalingam.ac.in/hostel_selector.php` | `hostel_selector.php` | 68 | hostel_select | 0 | database/connect.php | delete, select | no |
| `hostels.kalasalingam.ac.in/index.php` | `index.php` | 623 | getIPAddress, Decline | 0 | header.php, database/connect.php, check_payment.php, atom_chk.php, payu_recheck.php, billdesk_query.php, upload_content.php, jscript_core.php, footer.php | select | no |
| `hostels.kalasalingam.ac.in/login.php` | `login.php` | 599 | — | 2 | gc_config.php, database/connect.php, database/connect.php, coe_api.php | — | no |
| `hostels.kalasalingam.ac.in/mcharge.php` | `mcharge.php` | 94 | — | 0 | database/connect.php | — | no |
| `hostels.kalasalingam.ac.in/newmailfunction.php` | `newmailfunction.php` | 84 | geturl, sent_mail | 0 | database/connect.php, database/connect.php | select, update | yes |
| `hostels.kalasalingam.ac.in/off_declined.php` | `off_declined.php` | 80 | — | 0 | database/connect.php | delete, insert, update | no |
| `hostels.kalasalingam.ac.in/off_declined_addl.php` | `off_declined_addl.php` | 81 | — | 0 | database/connect.php | delete, insert, update | no |
| `hostels.kalasalingam.ac.in/offline_login.php` | `offline_login.php` | 241 | fnload | 1 | header.php, chk_year_change.php, coe_api.php, database/connect.php, jscript_core.php, footer.php | — | no |
| `hostels.kalasalingam.ac.in/offline_payment.php` | `offline_payment.php` | 186 | fnload | 1 | header.php, svr.php, jscript_core.php, footer.php | Select, select | no |
| `hostels.kalasalingam.ac.in/offline_payment_pu.php` | `offline_payment_pu.php` | 169 | — | 1 | header.php, svr.php, hostel_confirm.php, billdesk/config.php | update | no |
| `hostels.kalasalingam.ac.in/payment.php` | `payment.php` | 204 | fnload, pay_option_change | 1 | header.php, svr.php, jscript_core.php, footer.php | Update, select | no |
| `hostels.kalasalingam.ac.in/payment_billdesk.php` | `payment_billdesk.php` | 103 | — | 1 | header.php, svr.php, hostel_confirm.php, billdesk/config.php | — | no |
| `hostels.kalasalingam.ac.in/payment_billdesk_additional.php` | `payment_billdesk_additional.php` | 101 | — | 1 | header.php, svr.php, billdesk/config.php | insert | no |
| `hostels.kalasalingam.ac.in/print.php` | `print.php` | 666 | — | 0 | assets/dompdf/dompdf_config.inc.php, database/connect.php, database/get_image.php | SELECT | no |
| `hostels.kalasalingam.ac.in/print_bill.php` | `print_bill.php` | 134 | — | 0 | assets/dompdf/dompdf_config.inc.php, svr.php, database/connect.php | select | no |
| `hostels.kalasalingam.ac.in/print_bill_addl.php` | `print_bill_addl.php` | 140 | — | 0 | assets/dompdf/dompdf_config.inc.php, svr.php, database/connect.php | — | no |
| `hostels.kalasalingam.ac.in/qratatten_back.php` | `qratatten_back.php` | 50 | — | 0 | database/connect.php | Update, insert | no |
| `hostels.kalasalingam.ac.in/refresh_session.php` | `refresh_session.php` | 7 | — | 0 | — | — | no |
| `hostels.kalasalingam.ac.in/registration.php` | `registration.php` | 422 | fnload, inst_change, degree_change | 1 | header.php, database/connect.php, jscript_core.php, footer.php | Select, select | no |
| `hostels.kalasalingam.ac.in/registration_back.php` | `registration_back.php` | 130 | — | 0 | database/connect.php | insert, update | no |
| `hostels.kalasalingam.ac.in/rtype.php` | `rtype.php` | 61 | — | 0 | database/connect.php, hostel_selector.php | Select | no |
| `hostels.kalasalingam.ac.in/run_bill_raise.php` | `run_bill_raise.php` | 51 | — | 0 | database/connect.php, call_api.php | update | no |
| `hostels.kalasalingam.ac.in/run_due_raise.php` | `run_due_raise.php` | 45 | — | 0 | database/connect.php, call_api.php | update | no |
| `hostels.kalasalingam.ac.in/select.php` | `select.php` | 735 | fnload, getState, confirm_room, getrooms, chk, mess_change, onesem, get, change | 1 | header.php, database/connect.php, covid_spl_booking_chk.php, conv_chk.php, hostel_selector.php, jscript_core.php, footer.php | Select, delete, select | no |
| `hostels.kalasalingam.ac.in/select_offline.php` | `select_offline.php` | 644 | fnload, getState, confirm_room, getrooms, chk, mess_change, onesem, get, change | 1 | header.php, database/connect.php, hostel_selector.php, jscript_core.php, footer.php | Select, delete, select | no |
| `hostels.kalasalingam.ac.in/student_atten_view.php` | `student_atten_view.php` | 275 | fnload, chk, validate_date | 0 | header.php, database/connect.php, jscript_core.php, footer.php | select | no |
| `hostels.kalasalingam.ac.in/student_leave_cancel.php` | `student_leave_cancel.php` | 52 | — | 0 | database/connect.php | UPDATE | no |
| `hostels.kalasalingam.ac.in/test.php` | `test.php` | 25 | — | 0 | — | update | yes |
| `hostels.kalasalingam.ac.in/update_fee_status.php` | `update_fee_status.php` | 126 | fnload, doupdate | 1 | header.php, jscript_core.php, footer.php | — | no |
| `hostels.kalasalingam.ac.in/update_fee_status_back.php` | `update_fee_status_back.php` | 40 | — | 0 | database/connect.php | update | no |
| `hostels.kalasalingam.ac.in/user_registration.php` | `user_registration.php` | 346 | fnload | 1 | header.php, jscript_core.php, footer.php | Select, select | no |
| `hostels.kalasalingam.ac.in/user_registration_back.php` | `user_registration_back.php` | 125 | — | 0 | database/connect.php | insert, update | no |
