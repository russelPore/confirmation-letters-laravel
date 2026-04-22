<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterAuditLog extends Model
{
    protected $table = 'letter_audit_logs';
    protected $fillable = [
        'letter_id', 'user_id', 'action',
        'old_values', 'new_values', 'ip_address', 'notes',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public function letter(): BelongsTo
    {
        return $this->belongsTo(ConfirmationLetter::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getActionLabelAttribute(): string
    {
        return match ($this->action) {
            'generated'      => '📄 Generated',
            'viewed'         => '👁 Viewed',
            'edited'         => '✏️ Edited',
            'downloaded'     => '⬇️ Downloaded',
            'status_changed' => '🔄 Status Changed',
            default          => ucfirst($this->action),
        };
    }
}
