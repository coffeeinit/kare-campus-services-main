<?php

declare(strict_types=1);

namespace App\Http\Controllers\Transport;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransportPageController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('module-placeholder', [
            'module' => 'Transport',
            'title' => (string) ($request->route('title') ?? 'Transport operations'),
        ]);
    }
}
