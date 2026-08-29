from pathlib import Path
import json
import re

root = Path('/home/ubuntu/work/kare-campus-services')
routes_text = (root / 'routes/web.php').read_text()
view_root = root / 'resources/views'
view_files = {p.relative_to(view_root).as_posix() for p in view_root.rglob('*.blade.php')}
php_files = {p.relative_to(root).as_posix() for p in root.rglob('*.php') if '.git' not in p.parts and 'storage' not in p.parts}
imports = {}
for match in re.finditer(r'use\s+(App\\[^;]+)(?:\s+as\s+([A-Za-z0-9_]+))?;', routes_text):
    full, alias = match.groups()
    imports[alias or full.rsplit('\\', 1)[-1]] = full
controller_refs = set(re.findall(r'([A-Z][A-Za-z0-9_]+)::class', routes_text))
missing_controllers = []
for short in controller_refs:
    fqcn = imports.get(short)
    if fqcn is None or fqcn.endswith('ModulePageController'):
        continue
    relative = fqcn.replace('App\\', 'app/').replace('\\', '/') + '.php'
    if relative not in php_files:
        missing_controllers.append(fqcn)
source_view_refs = set(re.findall(r"(?:view|extends|include|component)\(['\"]([^'\"]+)", '\n'.join(p.read_text(errors='ignore') for p in (root/'app').rglob('*.php'))))
missing_views = []
for ref in source_view_refs:
    candidate = ref.replace('.', '/') + '.blade.php'
    if candidate not in view_files and not ref.startswith('layouts.'):
        missing_views.append(ref)
route_count = len(re.findall(r'Route::(?:get|post|put|patch|delete|match|any)\(', routes_text))
registered = json.loads(__import__('subprocess').check_output(['php', 'artisan', 'route:list', '--json'], cwd=root))
registered_names = [r.get('name') for r in registered if r.get('name')]
blade_route_refs = set(re.findall(r"route\(['\"]([^'\"]+)", '\n'.join(p.read_text(errors='ignore') for p in view_root.rglob('*.blade.php'))))
optional_route_refs = {'register'}
missing_route_refs = sorted(ref for ref in blade_route_refs if ref not in set(registered_names) and ref not in optional_route_refs)
from collections import Counter
true_duplicates = [(name, count) for name, count in Counter(registered_names).items() if count > 1]
lines = [
    '# Final Laravel Codebase Audit', '',
    f'- Route declarations in source: **{route_count}**',
    f'- Registered framework routes: **{len(registered)}**',
    f'- Registered named routes: **{len(registered_names)}**',
    f'- True duplicate registered route names: **{len(true_duplicates)}**',
    f'- Generic `ModulePageController` route declarations: **{routes_text.count("ModulePageController::class")}**',
    f'- Blade templates: **{len(view_files)}**',
    f'- Missing imported controllers: **{len(set(missing_controllers))}**',
    f'- Missing statically referenced views: **{len(set(missing_views))}**',
    f'- Blade references to missing route names: **{len(missing_route_refs)}**', '',
    '## Findings', '',
]
if missing_controllers:
    lines.append('### Missing controllers')
    lines.extend(f'- `{x}`' for x in sorted(set(missing_controllers)))
if missing_views:
    lines.append('### Missing views')
    lines.extend(f'- `{x}`' for x in sorted(set(missing_views)))
if true_duplicates:
    lines.append('### True duplicate registered route names')
    lines.extend(f'- `{name}` appears {count} times' for name, count in sorted(true_duplicates))
if missing_route_refs:
    lines.append('### Blade references to missing route names')
    lines.extend(f'- `{name}`' for name in missing_route_refs)
if not missing_controllers and not missing_views and not true_duplicates and not missing_route_refs:
    lines.append('No missing imported controller, missing statically referenced view, or duplicate registered route name was detected.')
lines += ['', '## Interpretation', '', 'The generic ModulePageController count identifies routes that still intentionally use the project placeholder surface. They are not counted as full feature implementations. Source-level route suffixes may repeat inside named route groups, but the framework-registered route names are the authoritative duplicate check.']
report = root / 'docs/final-laravel-codebase-audit.md'
report.write_text('\n'.join(lines) + '\n')
print('\n'.join(lines))
