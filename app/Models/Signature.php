<?php
// File: app/Models/Signature.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Signature extends Model
{
    protected $fillable = [
        'user_id', 'name', 'title', 'signature_path',
        'signature_type', 'is_default', 'is_active', 'metadata',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active'  => 'boolean',
        'metadata'   => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getSignatureUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->signature_path);
    }

    /**
     * Set this as the default signature for the user
     */
    public function makeDefault(): void
    {
        $this->user->signatures()->update(['is_default' => false]);
        $this->update(['is_default' => true]);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }
}