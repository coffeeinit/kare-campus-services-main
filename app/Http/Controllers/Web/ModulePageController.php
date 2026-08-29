<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModulePageController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('module-placeholder', [
            'module' => (string) $request->route('module'),
            'title' => (string) $request->route('title'),
        ]);
    }
}
