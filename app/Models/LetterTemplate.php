<?php
// ============================================================
// FILE: app/Models/LetterTemplate.php
// ============================================================
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class LetterTemplate extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
    'name',
    'slug',
    'description',
    'content',
    'components',
    'placeholders',
    'category',
    'is_default',
    'is_active',
    'created_by',
    'updated_by',
];

protected $casts = [
    'components'   => 'array',
    'placeholders' => 'array',
    'is_default'   => 'boolean',
    'is_active'    => 'boolean',
];


    // Auto-generate slug from name
    protected static function booted(): void
    {
        static::creating(function (self $template) {
            if (empty($template->slug)) {
                $template->slug = Str::slug($template->name);
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function letters(): HasMany
    {
        return $this->hasMany(ConfirmationLetter::class, 'template_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    /**
     * Return all placeholder tokens found in content, e.g. {{employee_name}}
     */
    public function extractPlaceholders(): array
    {
        preg_match_all('/\{\{(\w+)\}\}/', $this->content, $matches);
        return array_unique($matches[1] ?? []);
    }
}