# Fees File Coverage Matrix

> The legacy Fees portal is a single shared finance domain. Hostel and Transport contribute fee dues and payment intents to this common ledger; they do not receive separate fee portals.

**Inventory:** 59 legacy files, including 53 PHP files.

| Category | Files |
|---|---:|
| fee-configuration | 14 |
| imports/batches | 11 |
| payments/reconciliation | 25 |
| reports | 5 |
| shared-infrastructure | 2 |
| student-fee-portal | 2 |

## File-by-file inventory

| Legacy file | Lines | Category | SQL signals | Request signals | Payment signals | Status |
|---|---:|---|---|---|---|---|
| `amount_in_words.php` | 58 | student-fee-portal | No | No | No | PARTIAL |
| `billdesk/BilldeskQuery.php` | 93 | payments/reconciliation | No | No | Yes | PARTIAL |
| `check_student_transaction.php` | 268 | payments/reconciliation | Yes | Yes | Yes | PARTIAL |
| `database/connect.php` | 639 | shared-infrastructure | Yes | No | Yes | PARTIAL |
| `edit_fees_head.php` | 255 | fee-configuration | Yes | Yes | Yes | PARTIAL |
| `edit_programme_fees.php` | 771 | fee-configuration | Yes | Yes | Yes | PARTIAL |
| `edit_student_fees.php` | 595 | fee-configuration | Yes | Yes | Yes | PARTIAL |
| `edit_student_fees_back.php` | 108 | fee-configuration | Yes | Yes | No | PARTIAL |
| `edit_student_quota.php` | 334 | fee-configuration | Yes | Yes | Yes | PARTIAL |
| `edit_transaction.php` | 1008 | payments/reconciliation | Yes | Yes | Yes | PARTIAL |
| `edit_transaction_back.php` | 137 | payments/reconciliation | Yes | Yes | Yes | PARTIAL |
| `fees_head.php` | 213 | fee-configuration | No | No | No | PARTIAL |
| `fees_head_back.php` | 76 | fee-configuration | Yes | Yes | No | PARTIAL |
| `fees_transaction.php` | 82 | payments/reconciliation | No | Yes | Yes | PARTIAL |
| `general_transaction_details.php` | 246 | payments/reconciliation | Yes | No | Yes | PARTIAL |
| `header.php` | 819 | fee-configuration | No | Yes | Yes | PARTIAL |
| `hostel.php` | 132 | fee-configuration | Yes | No | Yes | PARTIAL |
| `hostelbill.php` | 45 | fee-configuration | No | No | Yes | PARTIAL |
| `login.php` | 265 | shared-infrastructure | No | Yes | Yes | PARTIAL |
| `old_pgm_fee.php` | 67 | fee-configuration | Yes | Yes | No | PARTIAL |
| `pg_receipt_status.php` | 190 | payments/reconciliation | No | Yes | Yes | PARTIAL |
| `pg_transaction_report.php` | 207 | payments/reconciliation | Yes | Yes | Yes | PARTIAL |
| `pg_transactions.php` | 292 | payments/reconciliation | Yes | Yes | Yes | PARTIAL |
| `pg_transactions_submit.php` | 27 | payments/reconciliation | Yes | Yes | Yes | PARTIAL |
| `programmewise_fees.php` | 212 | fee-configuration | Yes | No | No | PARTIAL |
| `qr_transaction.php` | 500 | payments/reconciliation | Yes | Yes | Yes | PARTIAL |
| `qr_transaction_back.php` | 83 | payments/reconciliation | No | Yes | Yes | PARTIAL |
| `query_billdesk.php` | 71 | payments/reconciliation | Yes | Yes | Yes | PARTIAL |
| `query_billdesk_manual.php` | 141 | payments/reconciliation | Yes | Yes | Yes | PARTIAL |
| `reports/due_raised.php` | 624 | student-fee-portal | Yes | Yes | Yes | PARTIAL |
| `reports.php` | 350 | reports | Yes | No | No | PARTIAL |
| `sample-csv-duelist.csv` | 4 | imports/batches | No | No | No | PARTIAL |
| `sample-csv-pg.csv` | 12 | imports/batches | No | No | Yes | PARTIAL |
| `select_date_pg.php` | 89 | reports | Yes | Yes | Yes | PARTIAL |
| `status.php` | 17 | payments/reconciliation | No | No | No | PARTIAL |
| `status_meritto.php` | 17 | payments/reconciliation | No | No | Yes | PARTIAL |
| `status_meritto_fee.php` | 17 | payments/reconciliation | No | No | Yes | PARTIAL |
| `status_pg.php` | 17 | payments/reconciliation | No | No | No | PARTIAL |
| `status_pgm_fee.php` | 17 | payments/reconciliation | No | No | No | PARTIAL |
| `student_details_back.php` | 232 | reports | No | Yes | Yes | PARTIAL |
| `student_fees.php` | 216 | fee-configuration | Yes | No | No | PARTIAL |
| `tables/admission_details.php` | 42 | reports | Yes | Yes | Yes | PARTIAL |
| `tables/regno_details.php` | 35 | reports | Yes | Yes | No | PARTIAL |
| `tables/table_transaction.php` | 202 | payments/reconciliation | Yes | Yes | Yes | PARTIAL |
| `transport.php` | 132 | fee-configuration | Yes | No | Yes | PARTIAL |
| `upload_bulk_pgm_back.php` | 145 | imports/batches | Yes | Yes | No | PARTIAL |
| `upload_bulk_pgm_fee.php` | 167 | imports/batches | No | No | Yes | PARTIAL |
| `upload_due.php` | 155 | imports/batches | Yes | No | No | PARTIAL |
| `upload_due_back.php` | 139 | imports/batches | Yes | Yes | No | PARTIAL |
| `upload_meritto.php` | 155 | imports/batches | No | No | Yes | PARTIAL |
| `upload_meritto_back.php` | 196 | imports/batches | Yes | Yes | Yes | PARTIAL |
| `upload_meritto_fee.php` | 156 | imports/batches | No | No | Yes | PARTIAL |
| `upload_meritto_fee_back.php` | 152 | imports/batches | Yes | Yes | Yes | PARTIAL |
| `upload_pg.php` | 202 | imports/batches | Yes | No | Yes | PARTIAL |
| `upload_pg_back.php` | 160 | payments/reconciliation | Yes | Yes | Yes | PARTIAL |
| `uploadlog/status.txt` | 4 | payments/reconciliation | No | No | No | PARTIAL |
| `uploadlog/status_meritto_fee.txt` | 6 | payments/reconciliation | No | No | No | PARTIAL |
| `uploadlog/status_pgm_fee.txt` | 7 | payments/reconciliation | Yes | No | No | PARTIAL |
| `uploadlog/statuspg.txt` | 12 | payments/reconciliation | Yes | No | Yes | PARTIAL |

## Current Laravel replacements

| Shared capability | Current implementation |
|---|---|
| Fee heads and schedules | `Finance\FeesConfigurationController` and `resources/views/finance/configuration` |
| Common dues and student account | `Finance\FeesPortalController` and `resources/views/finance/dues`, `students` |
| CSV due imports | `Finance\FeeDueImportController` and `Finance\FeeDueImportService` |
| Transactions and reconciliation | `Finance\FeesPortalController` with concrete routes and views |
| Refund records | `FeeRefund` and shared refund view |
| Fee ledger reports | `Finance\FeesReportController` with CSV/XLSX exports |
| Payment callbacks | Shared signed `PaymentCallbackController` and `PaymentCallbackService` |
| Receipts | Shared `PaymentIntent`/`Receipt` ledger plus module-specific receipt presentations |

## Remaining parity work

The remaining files require exact legacy-contract review for provider-specific callbacks and response parsing, programme/quota/student fee editing, BillDesk and Meritto status variants, PG receipt/report layouts, bulk payment upload variants, and report column parity. These are intentionally marked **PARTIAL** until their legacy behavior is implemented and verified with PostgreSQL fixtures.
