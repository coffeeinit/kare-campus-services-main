<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hall;

use App\Http\Controllers\Controller;
use App\Models\HallApprovalFlow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HallApprovalFlowController extends Controller
{
    public function index(): View
    {
        $flows = HallApprovalFlow::query()->latest('id')->paginate(20);
        return view('hall.master.approval_flows', compact('flows'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'event_type' => ['required', 'in:uni_level,club,department,general'],
            'steps' => ['nullable', 'array', 'min:1'],
            'steps.*' => ['required', 'string', 'max:80'],
            'steps_text' => ['nullable', 'string'],
        ]);
        $steps = $this->normalizeSteps($data);
        if ($steps === []) {
            return back()->withInput()->withErrors(['steps' => 'Provide at least one approval step.']);
        }
        HallApprovalFlow::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'event_type' => $data['event_type'],
            'steps' => $steps,
            'is_active' => true,
        ]);
        return back()->with('status', 'Approval flow created.');
    }

    public function update(Request $request, HallApprovalFlow $flow): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'event_type' => ['required', 'in:uni_level,club,department,general'],
            'steps' => ['nullable', 'array', 'min:1'],
            'steps.*' => ['required', 'string', 'max:80'],
            'steps_text' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $steps = $this->normalizeSteps($data);
        if ($steps === []) {
            return back()->withInput()->withErrors(['steps' => 'Provide at least one approval step.']);
        }
        $flow->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'event_type' => $data['event_type'],
            'steps' => $steps,
            'is_active' => $data['is_active'] ?? $flow->is_active,
        ]);
        return back()->with('status', 'Approval flow updated.');
    }

    /** @param array<string, mixed> $data @return array<int, string> */
    private function normalizeSteps(array $data): array
    {
        $steps = array_map(static fn ($step): string => trim((string) $step), (array) ($data['steps'] ?? []));
        if (isset($data['steps_text']) && is_string($data['steps_text']) && trim($data['steps_text']) !== '') {
            foreach (preg_split('/[\r\n,]+/', $data['steps_text']) ?: [] as $line) {
                $line = trim((string) $line);
                if ($line !== '') {
                    $steps[] = $line;
                }
            }
        }
        return array_values(array_unique(array_filter($steps)));
    }

    public function destroy(HallApprovalFlow $flow): RedirectResponse
    {
        if ($flow->bookings()->where('status', 'pending_approval')->exists()) {
            return back()->withErrors(['flow' => 'This flow has pending bookings and cannot be deleted.']);
        }
        $flow->delete();
        return back()->with('status', 'Approval flow deleted.');
    }
}

