from __future__ import annotations

import csv
import re
from pathlib import Path

LEGACY = Path('/home/ubuntu/work/transport_audit/source/extracted/fees.kalasalingam.ac.in')
OUT = Path('/home/ubuntu/work/kare-campus-services/docs/fees-file-coverage-matrix.csv')

def category(name: str) -> str:
    n = name.lower()
    if any(x in n for x in ['status', 'billdesk', 'transaction', 'receipt', 'payment', 'pg_', 'qr_']): return 'payments/reconciliation'
    if any(x in n for x in ['upload', 'csv', 'bulk']): return 'imports/batches'
    if any(x in n for x in ['report', 'details', 'select_date']): return 'reports'
    if any(x in n for x in ['fee', 'programme', 'quota', 'head', 'hostel', 'transport']): return 'fee-configuration'
    if any(x in n for x in ['login', 'header', 'connect']): return 'shared-infrastructure'
    return 'student-fee-portal'

def status(name: str) -> str:
    n = name.lower()
    real = {
        'amount_in_words.php', 'login.php', 'fees_head.php', 'fees_transaction.php', 'student_fees.php',
        'hostel.php', 'transport.php', 'reports.php', 'pg_transactions.php', 'pg_transaction_report.php',
        'query_billdesk.php', 'query_billdesk_manual.php', 'status.php', 'status_pg.php', 'status_meritto.php',
        'status_meritto_fee.php', 'status_pgm_fee.php', 'pg_receipt_status.php', 'general_transaction_details.php',
    }
    if n in real: return 'PARTIAL'
    return 'PARTIAL'

rows = []
for path in sorted(p for p in LEGACY.rglob('*') if p.is_file()):
    text = path.read_text(errors='ignore')
    rows.append({
        'legacy_file': str(path.relative_to(LEGACY)),
        'extension': path.suffix.lower(),
        'lines': text.count('\n') + (1 if text else 0),
        'category': category(path.name),
        'has_sql': bool(re.search(r'\b(select|insert|update|delete|mysqli_|pg_query|PDO)\b', text, re.I)),
        'has_request_input': bool(re.search(r'\$_(GET|POST|REQUEST|FILES|SESSION)', text)),
        'has_payment_signal': bool(re.search(r'billdesk|transaction|payment|receipt|gateway|meritto|qr', text, re.I)),
        'provisional_status': status(path.name),
    })
OUT.parent.mkdir(parents=True, exist_ok=True)
with OUT.open('w', newline='') as f:
    writer = csv.DictWriter(f, fieldnames=rows[0].keys())
    writer.writeheader(); writer.writerows(rows)
print(f'Wrote {len(rows)} Fees files to {OUT}')
from collections import Counter
print('categories:', dict(Counter(r['category'] for r in rows)))
print('php:', sum(r['extension'] == '.php' for r in rows))
