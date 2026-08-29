from pathlib import Path
import json
import re

root = Path(__file__).resolve().parents[1]
inventory = json.loads((root / 'docs/hostel-complete-php-inventory.json').read_text())
ledger = (root / 'docs/hostel-file-coverage-ledger.md').read_text()
source = '\n'.join(p.read_text(errors='ignore') for p in root.glob('app/**/*.php'))
source += '\n' + '\n'.join(p.read_text(errors='ignore') for p in root.glob('resources/views/hostel/**/*.blade.php'))
source += '\n' + '\n'.join(p.read_text(errors='ignore') for p in root.glob('routes/**/*.php'))
source += '\n' + '\n'.join(p.read_text(errors='ignore') for p in root.glob('database/migrations/**/*.php'))
source += '\n' + '\n'.join(p.read_text(errors='ignore') for p in root.glob('database/seeders/**/*.php'))

rows = []
for item in inventory:
    name = item['file']
    match = re.search(rf'\| `{re.escape(name)}` \| \*\*([^*]+)\*\* \| ([^|]+)\|', ledger)
    status = match.group(1) if match else 'UNTRACKED'
    target = match.group(2).strip() if match else 'No ledger entry; requires classification.'
    stem = name.removesuffix('.php')
    tokens = [stem, stem.replace('_', ' ')]
    refs = []
    for token in tokens:
        if len(token) >= 4 and token.lower() in source.lower():
            refs.append(token)
    rows.append((name, status, target, ', '.join(dict.fromkeys(refs)) or 'No direct symbol/name reference found'))

untracked = [r for r in rows if r[1] == 'UNTRACKED']
with (root / 'docs/hostel-file-coverage-matrix.md').open('w') as f:
    f.write('# Complete Hostel PHP-to-Laravel Coverage Matrix\n\n')
    f.write('This matrix is generated from the archived Hostel PHP inventory. It must be reviewed file by file; a direct name reference is not by itself proof of functional parity.\n\n')
    f.write(f'**Archived files:** {len(rows)}  \n**Untracked files:** {len(untracked)}\n\n')
    f.write('| Legacy PHP file | Ledger status | Current Laravel target / boundary | Direct Laravel references |\n|---|---|---|---|\n')
    for name, status, target, refs in rows:
        f.write(f'| `{name}` | **{status}** | {target} | {refs} |\n')
    if untracked:
        f.write('\n## Untracked legacy files\n\n')
        for name, _, _, _ in untracked:
            f.write(f'- `{name}`\n')

print(f'Generated {len(rows)} rows; {len(untracked)} untracked files.')
