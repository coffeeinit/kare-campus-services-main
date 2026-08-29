# Transport Legacy-to-Laravel Parity Report

## Scope

The original Transport archive contains the Transport entry points under `transport.kalasalingam.ac.in`, including registration, booking, bus approval, route changes, reports, payment, offline payment, BillDesk, integration, photo upload, and year/batch update handlers. This report compares those functions with the current Laravel Transport routes, controllers, services, Blade views, migrations, and PostgreSQL tests.

## Verified concrete Laravel coverage

The current Laravel implementation has dedicated coverage for the student Transport workspace, independent Transport booking cycles, application creation and cancellation, application approval/rejection, bus assignment, route-change requests, route and stop master data, bus master data, offline payment submission and reconciliation, payment intents, signed payment callbacks, shared fee dues, receipt/PDF output, CSV/XLSX reports, student photo upload, Transport media storage, identity separation, and Transport-specific RBAC.

The Transport legacy profile update flow from `update_year_batch.php` and `update_year_batch_back.php` has now been migrated into dedicated `profile` and `updateProfile` methods, routes, and a Blade view. It updates mobile, email, joining batch, and current year through the modern Person and StudentProfile models. The Transport master-data view has also been expanded to expose existing backend handlers for buses, stops, routes, route stops/fares, cycle creation, cycle opening/closing, and bus/route updates.

## PostgreSQL evidence

The existing Transport and shared workflow tests pass. The new Transport profile test passes with four assertions. The complete project baseline before these latest Transport changes passed with 26 tests and 140 assertions. Route/view static checks report no missing imported controllers, missing statically referenced views, broken Blade route references, or duplicate registered route names.

## Remaining parity gaps

The legacy `ajax/booking_rep.php`, `ajax/booking_xls.php`, `ajax/rep.php`, and `ajax/xls.php` handlers are normalized into regular Laravel report/export routes rather than preserving AJAX filenames. Their report outputs are covered at the route/service level, but every legacy AJAX response shape is not yet compared byte-for-byte.

The legacy `change_route.php` and `ajax/change_bus.php` behavior is represented by the modern booking change-request and bus-assignment workflows. The domain transitions are implemented, but the old bulk-selection UI and exact seat-availability response semantics require additional dedicated tests if strict UI parity is required.

The legacy BillDesk query, clear, auto-clear, payback, and payment-specific files are consolidated into the shared signed callback, payment-event, receipt, and legacy integration services. Local HMAC validation, status transitions, and idempotency are tested, but no test contacts the real external gateway and the legacy response HTML is intentionally not reproduced.

The legacy `call_api.php`, `coe_api.php`, `gc_config.php`, and `mcharge.php` surfaces are represented by configuration, integration adapters, and Transport master-data/registration configuration. External API retries, mail/COE side effects, and production credentials remain environment-dependent and require external integration testing.

## Conclusion

The concrete Transport booking, allocation, payment, fee, receipt, report, media, profile, master-data, identity, and RBAC workflows are available in Laravel. The remaining work is exact legacy AJAX/HTML response parity and external integration behavior, not missing core Transport domain architecture. This report does not claim that every legacy PHP file has a file-for-file Laravel replacement.
