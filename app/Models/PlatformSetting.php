<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    protected $fillable = [
        'site_name',
        'tagline',
        'contact_email',
        'allow_registration',
        'max_active_listings',
        'announcement',
    ];

    protected function casts(): array
    {
        return [
            'allow_registration' => 'boolean',
            'max_active_listings' => 'integer',
        ];
    }
}
