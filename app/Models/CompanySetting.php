<?php
// File: app/Models/CompanySetting.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class CompanySetting extends Model
{
    protected $fillable = [
        'company_name', 'company_legal_name', 'registration_number', 'tax_number',
        'address', 'city', 'state', 'postal_code', 'country',
        'phone', 'email', 'website',
        'logo_path', 'header_image_path', 'primary_color', 'secondary_color',
        'letter_header_html', 'letter_footer_html',
        'default_signatory_name', 'default_signatory_title', 'default_signature_path',
    ];

    protected static function booted(): void
    {
        static::saved(function () {
            Cache::forget('company_settings');
        });
    }

    /**
     * Get the singleton company settings instance
     */
    public static function current(): self
    {
        return Cache::rememberForever('company_settings', function () {
            return self::first() ?? self::create([
                'company_name' => config('app.name'),
                'address' => 'Address not set',
                'country' => 'South Africa',
            ]);
        });
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_path 
            ? Storage::disk('public')->url($this->logo_path)
            : null;
    }

    public function getHeaderImageUrlAttribute(): ?string
    {
        return $this->header_image_path 
            ? Storage::disk('public')->url($this->header_image_path)
            : null;
    }

    public function getDefaultSignatureUrlAttribute(): ?string
    {
        return $this->default_signature_path 
            ? Storage::disk('public')->url($this->default_signature_path)
            : null;
    }

    public function getFullAddressAttribute(): string
    {
        $parts = array_filter([
            $this->address,
            $this->city,
            $this->state,
            $this->postal_code,
            $this->country,
        ]);
        return implode(', ', $parts);
    }
}