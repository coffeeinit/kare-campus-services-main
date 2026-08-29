# Fees Legacy-to-Laravel Parity Report

## Scope

The legacy Fees archive contains fee-head and programme-fee configuration, student fee edits, due uploads, payment transactions, BillDesk/PG/QR status pages, reports, and Hostel/Transport fee entry points. Laravel consolidates these domains into a shared Finance and Payments portal used by both Hostel and Transport.

## Verified Laravel coverage

The shared Laravel portal has dedicated fee-head and fee-schedule configuration, shared fee due imports, student dues, student payments, payment-intent details, transaction listings, payment-event reconciliation and retry, refund requests, receipt access, unified fee-ledger reports, CSV/XLSX exports, and signed payment callbacks. Hostel and Transport fee-batch services create idempotent shared `fee_dues` records, and both domains use the same payment/receipt infrastructure.

The legacy fee-head and programme-fee edit surfaces are now represented by dedicated `updateHead` and `updateSchedule` handlers, routes, role-protected forms, and PostgreSQL coverage. The shared manual due-status path is now represented by a dedicated `updateDueStatus` handler, route, validation, form controls, and PostgreSQL coverage.

## PostgreSQL evidence

The Finance configuration and due mutation test passes with eight assertions. The complete project suite before the latest Fees changes passed with 27 tests and 144 assertions; after the latest test additions, the suite must be rerun before release. Migration, route, Blade, and PHP syntax checks remain part of the final validation.

## Consolidated or partial legacy areas

Legacy `upload_due.php` and its back handler are covered by the shared CSV due-import service, including row validation, student/fee-head resolution, duplicate prevention, and import-result records. Legacy programme-fee, student-fee, Meritto, PG, and QR upload files are not reproduced as separate filenames; only the unified due import and payment-event architecture is currently provided.

Legacy `fees_transaction.php`, `general_transaction_details.php`, `edit_transaction.php`, and status pages are consolidated into payment-intent detail, payment-event reconciliation, retry, receipt, and refund flows. The shared portal does not yet provide arbitrary manual payment-intent editing or every gateway-specific status-query screen.

Legacy BillDesk query, manual query, payment, PG transaction, QR transaction, and receipt-status files are consolidated into the signed gateway callback, HMAC verification, payment-event idempotency, receipts, and shared reports. Real external gateway behavior, legacy HTML response bodies, and gateway-specific manual query branches remain environment-dependent.

Legacy `hostel.php`, `hostelbill.php`, and `transport.php` are represented by Hostel/Transport fee-batch services and the shared fee ledger rather than duplicated fee tables. This is an intentional architecture improvement and is covered by shared ledger tests.

## Conclusion

The common Fees, Hostel Fees, Transport Fees, payment, reconciliation, receipt, and export architecture is implemented in Laravel. Fee-head/schedule editing and manual due-status mutation are now dedicated and tested. Exact file-for-file parity is not complete for specialized legacy PG/QR/Meritto uploads, arbitrary transaction editing, external gateway query screens, and external integration response semantics. Those are the remaining parity distinctions, not missing shared ledger architecture.
