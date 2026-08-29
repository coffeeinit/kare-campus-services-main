<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class HostelIntegrationController extends Controller
{
    public function health(): View
    {
        $services = collect(['fees', 'coe', 'billdesk', 'mailer'])->mapWithKeys(fn (string $service): array => [$service => [
            'configured' => filled(config("services.university.$service.url")),
            'url' => config("services.university.$service.url"),
            'api_key_configured' => filled(config("services.university.$service.api_key")),
        ]]);
        return view('hostel.integrations.health', compact('services'));
    }
}
