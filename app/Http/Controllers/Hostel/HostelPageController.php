<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HostelPageController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('module-placeholder', [
            'module' => 'Hostel',
            'title' => (string) ($request->route('title') ?? 'Hostel operations'),
        ]);
    }
}
