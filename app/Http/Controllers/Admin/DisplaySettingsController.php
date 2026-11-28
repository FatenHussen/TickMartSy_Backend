<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DisplaySettings\UpdateRequest;
use App\Services\Admin\DisplaySettingsService;

class DisplaySettingsController extends Controller
{
    public function __construct(private DisplaySettingsService $service) {}

    public function index()
    {
        return $this->sendResponse(data: $this->service->payload());
    }

    public function update(UpdateRequest $request)
    {
        $data = $this->service->update(
            (int) $request->validated('language_id'),
            (int) $request->validated('currency_id'),
        );

        return $this->sendResponse(
            data: $data,
            message: __('custom.display_settings_updated'),
        );
    }
}
