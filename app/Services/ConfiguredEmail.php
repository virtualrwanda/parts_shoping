<?php
namespace App\Services;

use App\Models\EmailSetting;
use Illuminate\Support\Facades\Schema;

class ConfiguredEmail
{
    public static function settings(): array
    {
        return Schema::hasTable('email_settings') ? (EmailSetting::find(1)?->configuration ?? []) : [];
    }

    public static function run(callable $callback, bool $force = false)
    {
        $settings = self::settings();
        if ((!($settings['enabled'] ?? false) && !$force) || !$settings) return $callback();
        $original = ['mail.default' => config('mail.default'), 'mail.from' => config('mail.from'), 'mail.mailers.managed_smtp' => config('mail.mailers.managed_smtp')];
        config(['mail.default' => 'managed_smtp', 'mail.from' => ['address' => $settings['from_address'], 'name' => $settings['from_name']],
            'mail.mailers.managed_smtp' => ['transport' => 'smtp', 'host' => $settings['host'], 'port' => $settings['port'],
                'scheme' => $settings['scheme'], 'username' => $settings['username'] ?? null, 'password' => $settings['password'] ?? null,
                'timeout' => 20, 'require_tls' => true]]);
        app('mail.manager')->purge('managed_smtp');
        try { return $callback(); }
        finally { app('mail.manager')->purge('managed_smtp'); config($original); }
    }
}
