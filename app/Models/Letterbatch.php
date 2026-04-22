<?php
// ============================================================
// FILE: app/Models/LetterBatch.php
// ============================================================
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LetterBatch extends Model
{
    use HasFactory;

    protected $table = 'letter_batches';
    protected $fillable = [
        'batch_id',
        'name',
        'template_id',
        'created_by',
        'total_count',
        'processed_count',
        'failed_count',
        'status',
        'notes',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'started_at'   => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(LetterTemplate::class);
    }

    public function letters(): HasMany
    {
        return $this->hasMany(ConfirmationLetter::class, 'batch_id', 'batch_id');
    }

    public function getProgressPercentAttribute(): int
    {
        if ($this->total_count === 0) return 0;
        return (int) round(($this->processed_count / $this->total_count) * 100);
    }

    public function isComplete(): bool
    {
        return $this->status === 'completed';
    }
}
