<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MessageTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'channel',
        'name',
        'subject',
        'body',
        'variables',
        'status',
        'author_id',
        'approved_by_id',
        'approved_at',
        'provider_template_name', 'language_code', 'provider_status', 'provider_checked_at', 'purpose', 'provider_header_format', 'provider_media_id',
    ];

    protected $casts = [
        'variables' => 'array',
        'approved_at' => 'datetime',
        'provider_checked_at' => 'datetime',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(MessageLog::class, 'template_id');
    }

    public function isApproved(): bool
    {
        if ($this->status !== 'approved') {
            return false;
        }

        if ($this->channel === 'whatsapp') {
            return $this->provider_status === 'APPROVED'
                && $this->provider_checked_at !== null
                && $this->provider_checked_at->gt(now()->subDay());
        }

        return true;
    }
}
