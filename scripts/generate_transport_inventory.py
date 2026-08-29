from __future__ import annotations

from pathlib import Path
import re

ROOT = Path('/home/ubuntu/work/transport_audit/source/extracted/transport.kalasalingam.ac.in')
OUT = Path('/home/ubuntu/work/kare-campus-services/docs/transport-file-coverage-matrix.md')

CATEGORY_RULES = [
    ('payment/integration', r'billdesk|payment|call_api|coe_api|run_bill|gc_config'),
    ('booking/approval', r'booking|approval|offline_select|change_bus'),
    ('route/fleet', r'route|bus_avail|bus_'),
    ('reports/export', r'report|xls|print'),
    ('identity/registration', r'login|registration|upload_photo|index'),
    ('shared/infrastructure', r'header|database|config|check_enabled|mcharge|qrcode'),
]

def category(name: str) -> str:
    lower = name.lower()
    for label, pattern in CATEGORY_RULES:
        if re.search(pattern, lower):
            return label
    return 'shared/transport'

def endpoint_type(name: str, text: str) -> str:
    lower = name.lower()
    if '/ajax/' in str(ROOT / name).replace('\\', '/'):
        return 'AJAX endpoint'
    if any(x in lower for x in ('run_', 'autoclear', 'clear_query')):
        return 'batch/reconciliation'
    if any(x in lower for x in ('print', 'xls', 'report')):
        return 'report/print'
    if any(x in lower for x in ('payment', 'billdesk', 'call_api', 'coe_api')):
        return 'payment/integration'
    if re.search(r'<form|method\s*=|REQUEST_METHOD', text, re.I):
        return 'HTML page/form'
    return 'PHP page/helper'

rows = []
for path in sorted(ROOT.rglob('*')):
    if not path.is_file() or path.suffix.lower() not in {'.php', '.js'}:
        continue
    rel = path.relative_to(ROOT).as_posix()
    text = path.read_text(errors='ignore')
    lines = text.count('\n') + (1 if text else 0)
    sql = len(re.findall(r'\b(select|insert|update|delete|call|exec|prepare)\b|->(query|rawquery|mquery|squery|insert|update|delete)', text, re.I))
    req = len(re.findall(r'\$_(GET|POST|REQUEST|SESSION|FILES|COOKIE)', text))
    external = len(re.findall(r'curl_init|file_get_contents\s*\(|billdesk|oauth|google|coe|api', text, re.I))
    rows.append((rel, lines, endpoint_type(rel, text), category(rel), sql, req, external))

php_rows = [r for r in rows if r[0].lower().endswith('.php')]
real = 0
partial = len(php_rows)
missing = 0

lines = [
    '# Transport Legacy File Coverage Matrix',
    '',
    '> This is the authoritative starting inventory for the Transport module. Every legacy PHP file is listed; status is intentionally **PARTIAL** until a concrete Laravel controller/service/view/test replacement is audited and validated.',
    '',
    '## Scope summary',
    '',
    '| Metric | Count |',
    '|---|---:|',
    f'| Legacy files inventoried | {len(rows)} |',
    f'| Legacy PHP files | {len(php_rows)} |',
    f'| Provisional REAL replacements | {real} |',
    f'| Provisional PARTIAL/integration boundaries | {partial} |',
    f'| Provisional MISSING replacements | {missing} |',
    '',
    'The existing Laravel Transport surface currently contains a placeholder page controller, so the matrix does not claim functional parity. The implementation order should start with schema and booking-cycle boundaries, followed by route/fleet administration, student registration, approvals, payments, reports, and external adapters.',
    '',
    '## File-by-file inventory',
    '',
    '| Legacy file | Lines | Endpoint type | Capability | SQL signals | Request/session signals | External/integration signals | Status | Laravel target |',
    '|---|---:|---|---|---:|---:|---:|---|---|',
]
for rel, lines_count, typ, cap, sql, req, external in rows:
    target = {
        'route/fleet': 'Transport route/fleet controllers, models, policies, migrations',
        'booking/approval': 'Transport booking and approval controllers, requests, policies, views',
        'payment/integration': 'Payments services, callbacks, reconciliation jobs, typed adapters',
        'reports/export': 'Report controllers, Blade views, PDF/XLSX exporters',
        'identity/registration': 'Unified identity/registration actions and student views',
        'shared/infrastructure': 'Shared middleware, config, storage, QR/media adapters',
        'shared/transport': 'Transport-specific controller/service/view or migration',
    }.get(cap, 'Transport module implementation')
    lines.append(f'| `{rel}` | {lines_count} | {typ} | {cap} | {sql} | {req} | {external} | **PARTIAL** | {target} |')

lines += ['', '## Audit rules', '', 'A file can move from **PARTIAL** to **REAL** only when its user-visible behavior, authorization boundary, persistence behavior, and error path are covered by Laravel code and verification. Provider-specific files remain partial only when the provider contract or production credentials are genuinely unavailable; the typed boundary, signed/idempotent handling, and test fixtures must still exist.', '', '## Recommended implementation sequence', '', '1. Establish Transport migrations and domain models for independent booking cycles, routes, buses, stops, seat/capacity rules, student registrations, and approvals.', '2. Replace route/fleet and booking dashboards with permission-protected controllers, validated requests, policies, and Blade views.', '3. Implement student registration, photo/media handling, booking changes, offline approval, and receipt/print workflows.', '4. Add shared-fee integration through the existing payment boundary, then implement signed BillDesk callbacks, queries, reconciliation, and scheduled fee synchronization.', '5. Complete report parity with filtered CSV/XLSX/PDF exports and add PostgreSQL-compatible verification scripts and feature tests.', '']
OUT.write_text('\n'.join(lines) + '\n')
print(f'wrote {OUT} with {len(rows)} files ({len(php_rows)} PHP)')
