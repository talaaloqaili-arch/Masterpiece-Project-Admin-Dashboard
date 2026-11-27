<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use App\Models\Setting;
use App\Services\PlatformSettings;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = PlatformSettings::DEFAULTS;
        $legacy = PlatformSetting::query()->first();

        if ($legacy) {
            $settings = array_merge($settings, $legacy->only(array_keys($settings)));
        }

        foreach ($settings as $key => $value) {
            Setting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
