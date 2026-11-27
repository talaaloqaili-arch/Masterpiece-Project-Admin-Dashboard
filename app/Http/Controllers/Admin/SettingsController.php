<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsRequest;
use App\Services\PlatformSettings;

class SettingsController extends Controller
{
    public function __construct(private PlatformSettings $settings) {}

    public function edit()
    {
        return view('admin.settings', ['settings' => $this->settings->all()]);
    }

    public function update(SettingsRequest $request)
    {
        $data = $request->validated();
        $data['allow_registration'] = $request->boolean('allow_registration');
        $data['max_active_listings'] = (int) $data['max_active_listings'];
        $data['announcement'] = (string) ($data['announcement'] ?? '');
        $this->settings->update($data);

        return back()->with('success', 'Platform settings saved.');
    }
}
