<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Admin\DisplaySettingsService;

class DisplaySettingsController extends Controller
{
    public function __construct(private DisplaySettingsService $service) {}

    public function show()
    {
        return $this->sendResponse(data: $this->service->payload());
    }
}
