<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsRequest;
use App\Services\PlatformSettings;
use Illuminate\Http\JsonResponse;

class SettingsController extends Controller
{
    public function __construct(private PlatformSettings $settings) {}

    public function show(): JsonResponse
    {
        return response()->json(['data' => $this->settings->all()]);
    }
    public function store(SettingsRequest $request): JsonResponse
    {
        return $this->update($request);
    }

    public function update(SettingsRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['allow_registration'] = $request->boolean('allow_registration');
        $data['max_active_listings'] = (int) $data['max_active_listings'];
        $data['announcement'] = (string) ($data['announcement'] ?? '');
        $this->settings->update($data);

        return response()->json([
            'message' => 'Platform settings saved.',
            'data' => $this->settings->all(),
        ]);
    }
}
