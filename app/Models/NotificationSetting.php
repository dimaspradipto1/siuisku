<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

#[Fillable([
    'wa_enabled',
    'wa_provider',
    'wa_endpoint',
    'wa_api_token',
    'email_enabled',
    'notify_on_submit',
    'notify_on_review',
])]
class NotificationSetting extends Model
{
    protected function casts(): array
    {
        return [
            'wa_enabled' => 'boolean',
            'email_enabled' => 'boolean',
            'notify_on_submit' => 'boolean',
            'notify_on_review' => 'boolean',
        ];
    }

    public static function current(): self
    {
        if (! Schema::hasTable('notification_settings')) {
            return new self([
                'wa_enabled' => false,
                'wa_provider' => 'fonnte',
                'wa_endpoint' => 'https://api.fonnte.com/send',
                'email_enabled' => false,
                'notify_on_submit' => true,
                'notify_on_review' => true,
            ]);
        }

        return self::query()->first() ?? self::create([
            'wa_enabled' => false,
            'wa_provider' => 'fonnte',
            'wa_endpoint' => 'https://api.fonnte.com/send',
            'email_enabled' => false,
            'notify_on_submit' => true,
            'notify_on_review' => true,
        ]);
    }
}
