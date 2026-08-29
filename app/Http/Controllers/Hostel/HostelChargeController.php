<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use App\Models\Hostel;
use App\Models\HostelChargeType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HostelChargeController extends Controller
{
    public function index(): View
    {
        return view('hostel/master/charges', ['charges' => HostelChargeType::query()->with('hostel')->latest('id')->paginate(25), 'hostels' => Hostel::query()->where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['hostel_id' => ['nullable', 'integer', 'exists:hostels,id'], 'code' => ['required', 'string', 'max:60'], 'name' => ['required', 'string', 'max:180'], 'category' => ['required', 'in:concession,mess,room,bed,other'], 'room_type' => ['nullable', 'string', 'max:50'], 'bed_type' => ['nullable', 'string', 'max:50'], 'amount' => ['required', 'numeric', 'min:0'], 'one_semester' => ['nullable', 'boolean']]);
        HostelChargeType::create($data + ['one_semester' => (bool) ($data['one_semester'] ?? false), 'is_active' => true]);
        return back()->with('status', 'Hostel charge type created.');
    }

    public function deactivate(HostelChargeType $charge): RedirectResponse
    {
        $charge->update(['is_active' => false]);
        return back()->with('status', 'Hostel charge type deactivated.');
    }
}
