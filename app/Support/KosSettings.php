<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan kos: nilai di tabel `settings` menimpa nilai config/kos.php.
 * Key memakai notasi titik yang sama dengan config, mis. "billing.due_day".
 */
class KosSettings
{
    /** Key yang boleh diubah lewat menu Pengaturan beserta tipenya. */
    public const EDITABLE = [
        'name' => 'string',
        'address' => 'string',
        'owner_name' => 'string',
        'phone' => 'string',
        'default_rent' => 'int',
        'default_deposit' => 'int',
        'billing.due_day' => 'int',
        'billing.grace_days' => 'int',
        'billing.late_fee' => 'int',
        'utilities.allocation' => 'string',
        'utilities.charge_lag_months' => 'int',
    ];

    protected ?array $overrides = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $overrides = $this->overrides();

        if (array_key_exists($key, $overrides)) {
            return $this->cast($key, $overrides[$key]);
        }

        return config('kos.'.$key, $default);
    }

    public function set(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, self::EDITABLE)) {
                continue;
            }
            Setting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }
        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget('kos.settings');
        $this->overrides = null;
    }

    protected function overrides(): array
    {
        if ($this->overrides !== null) {
            return $this->overrides;
        }

        try {
            return $this->overrides = Cache::rememberForever('kos.settings', function () {
                if (! Schema::hasTable('settings')) {
                    return [];
                }

                return Setting::query()->pluck('value', 'key')->all();
            });
        } catch (\Throwable) {
            return $this->overrides = [];
        }
    }

    protected function cast(string $key, mixed $value): mixed
    {
        return match (Arr::get(self::EDITABLE, $key, 'string')) {
            'int' => (int) $value,
            'bool' => (bool) $value,
            default => $value,
        };
    }
}
