<?php

namespace App\Models;

use Database\Factories\OtpFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'mobile',
    'code_hash',
    'attempts',
    'ip_address',
    'user_agent',
    'expires_at',
    'used_at',
    'created_at',
])]
class Otp extends Model
{
    /** @use HasFactory<OtpFactory> */
    use HasFactory;

    public $timestamps = false;

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * @param  Builder<Otp>  $query
     * @return Builder<Otp>
     */
    public function scopeUnconsumed(Builder $query): Builder
    {
        return $query->whereNull('used_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
