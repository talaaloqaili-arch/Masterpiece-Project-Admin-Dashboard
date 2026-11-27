<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('site_name', 60);
            $table->string('tagline', 150);
            $table->string('contact_email');
            $table->boolean('allow_registration')->default(true);
            $table->unsignedSmallInteger('max_active_listings')->default(10);
            $table->string('announcement', 300)->default('');
            $table->timestamps();
        });

        $settings = [
            'site_name' => 'SkillBridge',
            'tagline' => 'I teach what I know, and I learn what I need.',
            'contact_email' => 'support@skillbridge.test',
            'allow_registration' => true,
            'max_active_listings' => 10,
            'announcement' => '',
        ];

        $legacyFile = storage_path('app/private/platform-settings.json');
        if (is_file($legacyFile)) {
            $legacySettings = json_decode(file_get_contents($legacyFile), true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($legacySettings)) {
                throw new RuntimeException('The legacy platform settings file must contain a JSON object.');
            }

            $settings = array_merge($settings, array_intersect_key($legacySettings, $settings));
            $settings['allow_registration'] = filter_var($settings['allow_registration'], FILTER_VALIDATE_BOOLEAN);
            $settings['max_active_listings'] = (int) $settings['max_active_listings'];
        }

        $settings['created_at'] = now();
        $settings['updated_at'] = now();
        DB::table('platform_settings')->insert($settings);
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_settings');
    }
};
