<?php

namespace App\Models;

use App\Enums\EmailLogStatus;
use App\Enums\MailAudience;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class EmailLog extends Model
{
    protected $fillable = [
        'audience',
        'status',
        'to_email',
        'to_name',
        'user_id',
        'subject',
        'view',
        'mailer',
        'from_address',
        'from_name',
        'queued',
        'error',
        'meta',
        'sent_at',
        'failed_at',
    ];

    protected function casts(): array
    {
        return [
            'audience' => MailAudience::class,
            'status' => EmailLogStatus::class,
            'queued' => 'boolean',
            'meta' => 'array',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function markSent(): void
    {
        $this->forceFill([
            'status' => EmailLogStatus::Sent,
            'sent_at' => now(),
            'failed_at' => null,
            'error' => null,
        ])->save();
    }

    public function markFailed(string $message): void
    {
        $this->forceFill([
            'status' => EmailLogStatus::Failed,
            'failed_at' => now(),
            'error' => Str::limit($message, 2000),
        ])->save();
    }

    public function scopeStatus(Builder $query, EmailLogStatus|string $status): Builder
    {
        return $query->where('status', $status instanceof EmailLogStatus ? $status->value : $status);
    }
}
