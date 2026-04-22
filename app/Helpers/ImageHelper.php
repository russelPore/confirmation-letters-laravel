<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ImageHelper
{
    /**
     * Convert storage path to base64 data URI for PDF/email embedding
     */
    public static function toBase64(?string $path): string
    {
        if (!$path) {
            return '';
        }

        // Determine full path
        $fullPath = self::resolveImagePath($path);

        if (!$fullPath || !file_exists($fullPath)) {
            return '';
        }

        try {
            $imageData = file_get_contents($fullPath);
            if ($imageData === false) {
                return '';
            }

            // Detect MIME type
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $fullPath);
            finfo_close($finfo);

            // Return data URI
            return "data:{$mimeType};base64," . base64_encode($imageData);
        } catch (\Exception $e) {
            Log::error('Failed to convert image to base64', [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);
            return '';
        }
    }

    /**
     * Convert storage path to public URL for web display
     */
    public static function toUrl(?string $path): string
    {
        if (!$path) {
            return '';
        }

        // Remove 'public/' prefix if present
        $cleanPath = str_replace('public/', '', $path);

        if (Storage::disk('public')->exists($cleanPath)) {
            return asset('storage/' . $cleanPath);
        }

        return '';
    }

    /**
     * Resolve storage path to absolute filesystem path
     */
    private static function resolveImagePath(string $path): ?string
    {
        // Already absolute path
        if (file_exists($path)) {
            return $path;
        }

        // Try as storage path
        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->path($path);
        }

        // Try without 'public/' prefix
        $cleanPath = str_replace('public/', '', $path);
        if (Storage::disk('public')->exists($cleanPath)) {
            return Storage::disk('public')->path($cleanPath);
        }

        return null;
    }
}
