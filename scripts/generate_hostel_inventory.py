from pathlib import Path
import json
import re

root = Path('/tmp/hostel_legacy_reaudit')
project = Path(__file__).resolve().parents[1]
hostel_files = sorted(p for p in root.rglob('*.php') if '/hostels.' in str(p))
records = []
for p in hostel_files:
    text = p.read_text(errors='ignore')
    records.append({
        'file': p.name,
        'path': str(p.relative_to(root)),
        'lines': len(text.splitlines()),
        'functions': re.findall(r'function\s+([A-Za-z_][A-Za-z0-9_]*)\s*\(', text),
        'forms': re.findall(r'<form[^>]*(?:action|method)=[^>]*>', text, re.I),
        'includes': re.findall(r'(?:include|include_once|require|require_once)\s*\(?["\']([^"\']+)', text, re.I),
        'sql_operations': sorted(set(re.findall(r'\b(SELECT|INSERT|UPDATE|DELETE|MERGE)\b', text, re.I))),
        'redirects': re.findall(r'(?:header\s*\(\s*["\']Location:\s*|window\.location\s*=\s*["\'])([^"\']+)', text, re.I),
        'external_calls': bool(re.search(r'curl_init|curl_exec|mail\s*\(|file_get_contents\s*\(\s*["\']https?://', text, re.I)),
    })
(project / 'docs/hostel-complete-php-inventory.json').write_text(json.dumps(records, indent=2))
with (project / 'docs/hostel-complete-php-inventory.md').open('w') as f:
    f.write('# Complete Hostel PHP Inventory\n\nThis inventory is generated from the archived Hostel source. Transport files are excluded.\n\n')
    f.write(f'**Archived Hostel PHP path instances:** {len(records)}\n\n')
    f.write('| Source path | File | Lines | Functions | Forms | Includes | SQL | External calls |\n|---|---|---:|---|---:|---|---|---|\n')
    for r in records:
        f.write(f"| `{r['path']}` | `{r['file']}` | {r['lines']} | {', '.join(r['functions']) or '—'} | {len(r['forms'])} | {', '.join(r['includes']) or '—'} | {', '.join(r['sql_operations']) or '—'} | {'yes' if r['external_calls'] else 'no'} |\n")
print(f'Generated {len(records)} Hostel PHP path instances.')
