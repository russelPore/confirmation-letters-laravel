<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class ConfirmationLetter extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'reference_number',
        'employee_id',
        'template_id',
        'generated_by',
        'recipient_name',
        'recipient_title',
        'recipient_address',
        'recipient_email',
        'sender_name',
        'sender_company',
        'content',
        'custom_content',
        'html_content',
        'placeholders_data',
        'extra_fields',
        'subject',
        'status',
        'file_path',
        'file_disk',
        'generated_at',
        'last_viewed_at',
        'letter_date',
        'needs_update',
        'needs_update_reason',
        'is_batch',
        'batch_id',
    ];

    protected $casts = [
        'placeholders_data' => 'array',
        'extra_fields'      => 'array',
        'generated_at'      => 'datetime',
        'last_viewed_at'    => 'datetime',
        'needs_update'      => 'boolean',
        'is_batch'          => 'boolean',
    ];

    // ---------- Relationships ----------

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(LetterTemplate::class);
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(LetterBatch::class, 'batch_id', 'batch_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(LetterAuditLog::class, 'letter_id');
    }

    // ---------- Accessors ----------

    public function getEffectiveContentAttribute(): string
    {
        return $this->custom_content ?? $this->content;
    }

    public function getFileUrlAttribute(): ?string
    {
        if (!$this->file_path) return null;
        return Storage::disk($this->file_disk)->url($this->file_path);
    }

    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            'pending'    => ['label' => 'Pending',    'color' => 'yellow'],
            'queued'     => ['label' => 'Queued',     'color' => 'blue'],
            'generating' => ['label' => 'Generating', 'color' => 'indigo'],
            'generated'  => ['label' => 'Generated',  'color' => 'green'],
            'outdated'   => ['label' => 'Outdated',   'color' => 'orange'],
            'failed'     => ['label' => 'Failed',     'color' => 'red'],
            default      => ['label' => ucfirst($this->status), 'color' => 'gray'],
        };
    }

    // ---------- Scopes ----------

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeNeedsUpdate($query)
    {
        return $query->where('needs_update', true);
    }

    public function scopeForEmployee($query, int $employeeId)
    {
        return $query->where('employee_id', $employeeId);
    }

    // ---------- Helpers ----------

    public function markAsOutdated(string $reason = ''): void
    {
        $this->update([
            'needs_update'        => true,
            'needs_update_reason' => $reason,
            'status'              => 'outdated',
        ]);
    }

    public function hasFile(): bool
    {
        return $this->file_path
            && Storage::disk($this->file_disk)->exists($this->file_path);
    }
}
