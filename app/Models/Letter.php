<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Letter extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'employee_id', 'template_id', 'generated_by', 'signature_id', 'batch_id',
        'reference_number', 'subject', 'letter_date', 'effective_date',
        'sender_name', 'sender_title', 'sender_company', 'sender_address', 'sender_email',
        'receiver_name', 'receiver_title', 'receiver_address', 'receiver_email',
        'html_content', 'final_html', 'resolved_placeholders',
        'status', 'needs_update', 'update_reason',
        'pdf_path', 'pdf_disk', 'pdf_generated_at', 'sent_at',
    ];

    protected $casts = [
        'letter_date'            => 'date',
        'effective_date'         => 'date',
        'needs_update'           => 'boolean',
        'resolved_placeholders'  => 'array',
        'pdf_generated_at'       => 'datetime',
        'sent_at'                => 'datetime',
    ];

    const STATUSES = ['draft', 'generated', 'sent', 'outdated'];

    // ─── Relationships ─────────────────────────────────────────

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(LetterTemplate::class, 'template_id');
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function signature(): BelongsTo
    {
        return $this->belongsTo(Signature::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(LetterBatch::class, 'batch_id');
    }

    // ─── Accessors ─────────────────────────────────────────────

    public function getPdfUrlAttribute(): ?string
    {
        if (!$this->pdf_path) return null;
        return route('letters.download', $this);
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'draft'     => 'gray',
            'generated' => 'blue',
            'sent'      => 'green',
            'outdated'  => 'red',
            default     => 'gray',
        };
    }

    public function hasPdf(): bool
    {
        return $this->pdf_path && Storage::disk($this->pdf_disk)->exists($this->pdf_path);
    }

    // ─── Scopes ────────────────────────────────────────────────

    public function scopeOutdated($query)
    {
        return $query->where('needs_update', true);
    }

    public function scopeGenerated($query)
    {
        return $query->where('status', 'generated');
    }
}
