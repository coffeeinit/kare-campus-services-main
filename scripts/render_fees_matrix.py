from pathlib import Path
import csv
from collections import Counter

csv_path = Path('/home/ubuntu/work/kare-campus-services/docs/fees-file-coverage-matrix.csv')
md_path = Path('/home/ubuntu/work/kare-campus-services/docs/fees-file-coverage-matrix.md')
rows = list(csv.DictReader(csv_path.open()))
counts = Counter(r['category'] for r in rows)
lines = ['# Fees File Coverage Matrix', '', '> The legacy Fees portal is a single shared finance domain. Hostel and Transport contribute fee dues and payment intents to this common ledger; they do not receive separate fee portals.', '', f'**Inventory:** {len(rows)} legacy files, including {sum(r["extension"] == ".php" for r in rows)} PHP files.', '', '| Category | Files |', '|---|---:|']
for category, count in sorted(counts.items()): lines.append(f'| {category} | {count} |')
lines += ['', '## File-by-file inventory', '', '| Legacy file | Lines | Category | SQL signals | Request signals | Payment signals | Status |', '|---|---:|---|---|---|---|---|']
for r in rows:
    lines.append(f'| `{r["legacy_file"]}` | {r["lines"]} | {r["category"]} | {"Yes" if r["has_sql"] == "True" else "No"} | {"Yes" if r["has_request_input"] == "True" else "No"} | {"Yes" if r["has_payment_signal"] == "True" else "No"} | {r["provisional_status"]} |')
lines += ['', '## Current Laravel replacements', '', '| Shared capability | Current implementation |', '|---|---|', '| Fee heads and schedules | `Finance\\FeesConfigurationController` and `resources/views/finance/configuration` |', '| Common dues and student account | `Finance\\FeesPortalController` and `resources/views/finance/dues`, `students` |', '| CSV due imports | `Finance\\FeeDueImportController` and `Finance\\FeeDueImportService` |', '| Transactions and reconciliation | `Finance\\FeesPortalController` with concrete routes and views |', '| Refund records | `FeeRefund` and shared refund view |', '| Fee ledger reports | `Finance\\FeesReportController` with CSV/XLSX exports |', '| Payment callbacks | Shared signed `PaymentCallbackController` and `PaymentCallbackService` |', '| Receipts | Shared `PaymentIntent`/`Receipt` ledger plus module-specific receipt presentations |', '', '## Remaining parity work', '', 'The remaining files require exact legacy-contract review for provider-specific callbacks and response parsing, programme/quota/student fee editing, BillDesk and Meritto status variants, PG receipt/report layouts, bulk payment upload variants, and report column parity. These are intentionally marked **PARTIAL** until their legacy behavior is implemented and verified with PostgreSQL fixtures.']
md_path.write_text('\n'.join(lines) + '\n')
print(f'Wrote {md_path}')
