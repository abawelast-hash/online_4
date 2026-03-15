<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Employee extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'job_title', 'pin', 'pin_changed_at', 'phone',
        'unique_token', 'branch_id', 'device_fingerprint',
        'device_registered_at', 'device_bind_mode', 'security_level', 'is_active',
    ];

    protected $casts = [
        'pin_changed_at'       => 'datetime',
        'device_registered_at' => 'datetime',
        'device_bind_mode'     => 'integer',
        'security_level'       => 'integer',
        'is_active'            => 'boolean',
    ];

    protected $hidden = ['unique_token'];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class);
    }

    public function knownDevices(): HasMany
    {
        return $this->hasMany(KnownDevice::class);
    }

    public function tamperingCases(): HasMany
    {
        return $this->hasMany(TamperingCase::class);
    }

    public function secretReports(): HasMany
    {
        return $this->hasMany(SecretReport::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public static function findByToken(string $token): ?self
    {
        return static::where('unique_token', $token)
            ->where('is_active', true)
            ->first();
    }

    public static function findByPin(string $pin): ?self
    {
        return static::where('pin', $pin)
            ->where('is_active', true)
            ->first();
    }

    public static function generateUniqueToken(): string
    {
        do {
            $token = bin2hex(random_bytes(32));
        } while (static::withTrashed()->where('unique_token', $token)->exists());
        return $token;
    }

    public static function generateUniquePin(): string
    {
        do {
            $pin = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        } while (static::withTrashed()->where('pin', $pin)->exists());
        return $pin;
    }
}
