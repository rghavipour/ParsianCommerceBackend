<?php

namespace App\Models;

use App\Enums\SmsStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'order_id',
    'mobile',
    'template_name',
    'params',
    'status',
    'provider_message_id',
    'error_details',
    'retry_count',
    'sent_at',
    'created_at',
])]
class SmsLog extends Model
{
    public $timestamps = false;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'params' => 'array',
            'status' => SmsStatus::class,
            'retry_count' => 'integer',
            'sent_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
