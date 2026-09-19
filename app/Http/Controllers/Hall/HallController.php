<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hall;

use App\Http\Controllers\Controller;
use App\Models\Hall;
use App\Models\Institution;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HallController extends Controller
{
    public function index(): View
    {
        $halls = Hall::query()->with(['institution', 'rooms'])->where('is_active', true)->orderBy('name')->paginate(20);
        return view('hall.index', compact('halls'));
    }

    public function hallsList(): View
    {
        $halls = Hall::query()->with(['institution', 'rooms'])->where('is_active', true)->orderBy('name')->paginate(20);
        return view('hall.halls.index', compact('halls'));
    }

    public function showHall(Hall $hall): View
    {
        $hall->load(['institution', 'rooms' => fn ($query) => $query->orderBy('name')]);
        return view('hall.halls.show', compact('hall'));
    }

    public function adminIndex(): View
    {
        $halls = Hall::query()->with('institution')->withCount('rooms')->latest('id')->paginate(20);
        $institutions = Institution::query()->where('is_active', true)->orderBy('name')->get();
        return view('hall.master.halls', compact('halls', 'institutions'));
    }

    public function create(): View
    {
        $institutions = Institution::query()->where('is_active', true)->orderBy('name')->get();
        return view('hall.master.halls', ['halls' => Hall::query()->with('institution')->withCount('rooms')->latest('id')->paginate(20), 'institutions' => $institutions]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'institution_id' => ['required', 'integer', 'exists:institutions,id'],
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);
        Hall::create($data + ['is_active' => true]);
        return back()->with('status', 'Hall created.');
    }

    public function edit(Hall $hall): View
    {
        $institutions = Institution::query()->where('is_active', true)->orderBy('name')->get();
        return view('hall.master.halls', ['halls' => Hall::query()->with('institution')->withCount('rooms')->latest('id')->paginate(20), 'institutions' => $institutions, 'editing' => $hall]);
    }

    public function update(Request $request, Hall $hall): RedirectResponse
    {
        $data = $request->validate([
            'institution_id' => ['required', 'integer', 'exists:institutions,id'],
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1', 'max:10000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $hall->update($data);
        return back()->with('status', 'Hall updated.');
    }

    public function destroy(Hall $hall): RedirectResponse
    {
        if ($hall->rooms()->exists()) {
            return back()->withErrors(['hall' => 'This hall still has rooms. Remove its rooms first.']);
        }
        $hall->delete();
        return redirect()->route('halls.admin.halls.index')->with('status', 'Hall deleted.');
    }
}

