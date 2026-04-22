<?php
// ============================================================
// FILE: app/Models/Employee.php
// ============================================================
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'employee_number',
        'first_name',
        'last_name',
        'email',
        'phone',
        'gender',
        'date_of_birth',
        'national_id',

        'position',
        'department',
        'grade',
        'employment_type',
        'hire_date',
        'probation_end_date',
        'confirmation_date',
        'status',

        'basic_salary',
        'salary_currency',
        'pay_frequency',

        'branch',
        'report_to',

        'notes',
    ];

    protected $casts = [
        'hire_date'           => 'date',
        'confirmation_date'   => 'date',
        'probation_end_date'  => 'date',
        'date_of_birth'       => 'date',
        'basic_salary'        => 'decimal:2',
    ];


    // ---------- Relationships ----------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function letters(): HasMany
    {
        return $this->hasMany(ConfirmationLetter::class);
    }

    public function latestLetter(): HasMany
    {
        return $this->hasMany(ConfirmationLetter::class)->latestOfMany();
    }

    // ---------- Accessors ----------

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function getFormattedSalaryAttribute(): string
    {
        return $this->basic_salary
            ? $this->salary_currency . ' ' . number_format($this->basic_salary, 2)
            : 'N/A';
    }

    // ✅ NEW: Get company info dynamically
    public function getCompanyNameAttribute(): string
    {
        return \App\Models\CompanySetting::current()->company_name;
    }

    public function getCompanyAddressAttribute(): string
    {
        return \App\Models\CompanySetting::current()->address;
    }


    // ---------- Scopes ----------

    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('first_name', 'like', "%{$term}%")
                ->orWhere('last_name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('employee_number', 'like', "%{$term}%")
                ->orWhere('department', 'like', "%{$term}%");
        });
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    // ---------- Helpers ----------

    public function needsConfirmation(): bool
    {
        return $this->status === 'probation'
            && $this->hire_date?->diffInMonths(now()) >= 3;
    }

    public function hasGeneratedLetter(): bool
    {
        return $this->letters()
            ->whereIn('status', ['generated'])
            ->exists();
    }

    public function hasOutdatedLetter(): bool
    {
        return $this->letters()
            ->where('needs_update', true)
            ->exists();
    }
}
