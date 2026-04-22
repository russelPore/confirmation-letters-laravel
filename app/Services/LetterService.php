<?php
// ============================================================
// FILE: app/Services/LetterService.php
// ============================================================
namespace App\Services;

use App\Models\ConfirmationLetter;
use App\Models\Employee;
use App\Models\LetterBatch;
use App\Models\LetterTemplate;
use App\Models\LetterAuditLog;
use App\Jobs\GenerateConfirmationLetterJob;
use App\Jobs\ProcessBatchLettersJob;
use App\Models\CompanySetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;


class LetterService
{
    /**
     * Queue a single letter for generation.
     */
    public function queueSingleLetter(
        Employee $employee,
        LetterTemplate $template,
        array $overrides = []
    ): ConfirmationLetter {
        return DB::transaction(function () use ($employee, $template, $overrides) {

            $letter = ConfirmationLetter::create([
                'reference_number'  => $this->generateReferenceNumber($employee),
                'employee_id'       => $employee->id,
                'template_id'       => $template->id,
                'generated_by'      => Auth::id(),
                'recipient_name'    => $overrides['recipient_name']    ?? $employee->full_name,
                'recipient_title'   => $overrides['recipient_title']   ?? 'Mr./Ms.',
                'recipient_address' => $overrides['recipient_address'] ?? $employee->company_address,
                'recipient_email'   => $overrides['recipient_email']   ?? $employee->email,
                'extra_fields'      => $overrides['extra_fields']      ?? [],
                'content'           => '',  // filled by job
                'subject'           => 'Confirmation Letter for ' . $employee->full_name,
                'sender_name'      => $overrides['sender_name']       ?? Auth::user()->name,
                'sender_company'   => $overrides['sender_company']    ?? $employee->company_name,
                'letter_date'      => Carbon::now()->format('Y-m-d'),
                'html_content'     => '',  // filled by job
                'status'            => 'queued',
                'is_batch'          => false,
            ]);

            GenerateConfirmationLetterJob::dispatch($letter->id)
                ->onQueue('letters');

            $this->logAction($letter, 'generated', null, ['status' => 'queued']);

            return $letter;
        });
    }

    /**
     * Queue a batch of letters for multiple employees.
     */
    public function queueBatchLetters(
        array $employeeIds,
        LetterTemplate $template,
        string $batchName = ''
    ): LetterBatch {
        return DB::transaction(function () use ($employeeIds, $template, $batchName) {

            $batchId = Str::uuid()->toString();
            Log::info("Created By" . Auth::id());
            $batch = LetterBatch::create([
                'batch_id'    => $batchId,
                'name'        => $batchName ?: 'Batch ' . now()->format('Y-m-d H:i'),
                'template_id' => $template->id,
                'employee_ids' => json_encode($employeeIds),
                'created_by'  => Auth::id(),
                'total_count' => count($employeeIds),
                'status'      => 'queued',
            ]);

            foreach ($employeeIds as $employeeId) {
                $employee = Employee::findOrFail($employeeId);

                ConfirmationLetter::create([
                    'reference_number' => $this->generateReferenceNumber($employee),
                    'employee_id'      => $employeeId,
                    'template_id'      => $template->id,
                    'generated_by'     => Auth::id(),
                    'recipient_name'   => $employee->full_name,
                    'recipient_email'  => $employee->email,
                    'content'          => '',
                    'status'           => 'queued',
                    'subject'           => 'Confirmation Letter for ' . $employee->full_name,
                    'sender_name'      => $overrides['sender_name']       ?? Auth::user()->name,
                    'sender_company'   => $overrides['sender_company']    ?? $employee->company_name,
                    'letter_date'      => Carbon::now()->format('Y-m-d'),
                    'html_content'     => '',  // filled by job
                    'is_batch'         => true,
                    'batch_id'         => $batchId,
                ]);
            }

            // Dispatch a single batch job that processes all letters
            ProcessBatchLettersJob::dispatch($batchId)
                ->onQueue('letters');

            return $batch;
        });
    }

    /**
     * Render the letter HTML by replacing placeholders with employee data.
     */
    public function renderLetter(ConfirmationLetter $letter): string
    {
        $template = $letter->template;
        $employee = $letter->employee;

        $placeholders = $this->buildPlaceholderData($letter, $employee);
        $letter->update(['placeholders_data' => $placeholders]);

        $content = $template->content;
        foreach ($placeholders as $key => $value) {
            $content = str_replace("{{{$key}}}", $value, $content);
            $content = str_replace("{{$key}}", $value, $content); // also handle {{ key }}
        }

        return $content;
    }

    /**
     * Build all placeholder key => value pairs for a letter.
     * NOW USES DYNAMIC COMPANY SETTINGS!
     */
    public function buildPlaceholderData(ConfirmationLetter $letter, Employee $employee): array
    {
        $today = Carbon::now();
        $extraFields = $letter->extra_fields ?? [];

        $company = CompanySetting::current();

        $data = [
            // ... all other placeholders remain the same ...

            // Employee Info
            'employee_name'        => $employee->full_name,
            'employee_first_name'  => $employee->first_name,
            'employee_last_name'   => $employee->last_name,
            'employee_number'      => $employee->employee_number,
            'employee_email'       => $employee->email,
            'employee_phone'       => $employee->phone ?? '',
            'position'             => $employee->position,
            'department'           => $employee->department,
            'employment_type'      => ucwords(str_replace('_', ' ', $employee->employment_type)),
            'hire_date'            => $employee->hire_date?->format('d F Y') ?? '',
            'confirmation_date'    => $employee->confirmation_date?->format('d F Y') ?? $today->format('d F Y'),
            'salary'               => $employee->formatted_salary,

            // Company Info
            'company_name'         => $company->company_name,
            'company_legal_name'   => $company->company_legal_name ?? $company->company_name,
            'company_address'      => $company->address,
            'company_full_address' => $company->full_address,
            'company_city'         => $company->city ?? '',
            'company_state'        => $company->state ?? '',
            'company_postal_code'  => $company->postal_code ?? '',
            'company_country'      => $company->country,
            'company_phone'        => $company->phone ?? '',
            'company_email'        => $company->email ?? '',
            'company_website'      => $company->website ?? '',
            'company_registration' => $company->registration_number ?? '',
            'company_tax_number'   => $company->tax_number ?? '',

            // Company Branding
            'company_logo_url'     => $this->imageToBase64($company->logo_path, 200, 80),
            'company_header_url'   => $this->imageToBase64($company->header_image_path, 800, 200),
            'primary_color'        => $company->primary_color,
            'secondary_color'      => $company->secondary_color,

            // Recipient
            'recipient_name'       => $letter->recipient_name ?? $employee->full_name,
            'recipient_title'      => $letter->recipient_title ?? '',
            'recipient_address'    => $letter->recipient_address ?? $company->address,
            'recipient_email'      => $letter->recipient_email ?? $employee->email,

            // Letter Meta
            'letter_date'          => $today->format('d F Y'),
            'letter_month_year'    => $today->format('F Y'),
            'reference_number'     => $letter->reference_number,
            'current_year'         => $today->format('Y'),
            'current_month'        => $today->format('F'),
            'current_day'          => $today->format('d'),
        ];

        // ✅ NEW: Smart signature selection with proper precedence
        $signatureData = $this->getSignatureForLetter($letter);
        $data = array_merge($data, $signatureData);

        // Merge any dynamic extra fields
        foreach ($extraFields as $field) {
            if (!empty($field['key']) && isset($field['value'])) {
                $data[$field['key']] = $field['value'];
            }
        }

        return $data;
    }

    /**
     * ✅ NEW: Get the appropriate signature for a letter with smart precedence
     */
    private function getSignatureForLetter(ConfirmationLetter $letter): array
    {
        $company = CompanySetting::current();
        $signaturePath = null;
        $signatoryName = $company->default_signatory_name ?? 'HR Manager';
        $signatoryTitle = $company->default_signatory_title ?? 'Human Resources';

        // Priority 1: If letter is signed, use the actual signer's signature
        if ($letter->workflow_status === 'signed' && $letter->signature_path && $letter->signer_id) {
            $signaturePath = $letter->signature_path;
            $signatoryName = $letter->signer->name ?? $signatoryName;

            // Try to get title from the signature record
            if ($letter->signer) {
                $userSignature = $letter->signer->signatures()
                    ->where('signature_path', $letter->signature_path)
                    ->first();

                if ($userSignature && $userSignature->title) {
                    $signatoryTitle = $userSignature->title;
                }
            }

            Log::info('Using signed letter signature', [
                'letter_id' => $letter->id,
                'signer_id' => $letter->signer_id,
                'signature_path' => $signaturePath,
            ]);
        }
        // Priority 2: If letter has a designated signer (not yet signed), use their default signature
        elseif ($letter->signer_id) {
            $userDefaultSig = \App\Models\Signature::where('user_id', $letter->signer_id)
                ->where('is_default', true)
                ->where('is_active', true)
                ->first();

            if ($userDefaultSig) {
                $signaturePath = $userDefaultSig->signature_path;
                $signatoryName = $userDefaultSig->user->name;
                $signatoryTitle = $userDefaultSig->title ?? $signatoryTitle;

                Log::info('Using designated signer default signature', [
                    'letter_id' => $letter->id,
                    'signer_id' => $letter->signer_id,
                    'signature_path' => $signaturePath,
                ]);
            }
        }
        // Priority 3: If letter generator has a default signature, use it
        elseif ($letter->generated_by) {
            $generatorSig = \App\Models\Signature::where('user_id', $letter->generated_by)
                ->where('is_default', true)
                ->where('is_active', true)
                ->first();

            if ($generatorSig) {
                $signaturePath = $generatorSig->signature_path;
                $signatoryName = $generatorSig->user->name;
                $signatoryTitle = $generatorSig->title ?? $signatoryTitle;

                Log::info('Using letter generator default signature', [
                    'letter_id' => $letter->id,
                    'generated_by' => $letter->generated_by,
                    'signature_path' => $signaturePath,
                ]);
            }
        }
        // Priority 4: Current logged-in user's default signature
        elseif (Auth::check()) {
            $currentUserSig = \App\Models\Signature::where('user_id', Auth::id())
                ->where('is_default', true)
                ->where('is_active', true)
                ->first();

            if ($currentUserSig) {
                $signaturePath = $currentUserSig->signature_path;
                $signatoryName = Auth::user()->name;
                $signatoryTitle = $currentUserSig->title ?? $signatoryTitle;

                Log::info('Using current user default signature', [
                    'letter_id' => $letter->id,
                    'user_id' => Auth::id(),
                    'signature_path' => $signaturePath,
                ]);
            }
        }

        // Priority 5: Fallback to company default signature
        if (!$signaturePath && $company->default_signature_path) {
            $signaturePath = $company->default_signature_path;

            Log::info('Using company default signature', [
                'letter_id' => $letter->id,
                'signature_path' => $signaturePath,
            ]);
        }

        // Convert signature to base64 with processing (max 200x60px for signatures)
        $signatureBase64 = $this->imageToBase64($signaturePath, 200, 60);

        return [
            'signatory_name'        => $signatoryName,
            'signatory_title'       => $signatoryTitle,
            'default_signature_url' => $signatureBase64,
            'letter_signature_url'  => $signatureBase64, // Same as default for consistency
        ];
    }

    /**
     * ✅ UPDATED: Convert image to base64 with processing (crop, resize, optimize)
     */
    private function imageToBase64(?string $path, int $maxWidth = null, int $maxHeight = null): string
    {
        if (!$path) {
            return '';
        }

        $fullPath = $this->resolveImagePath($path);

        if (!$fullPath || !file_exists($fullPath)) {
            Log::warning('Image not found for base64 conversion', ['path' => $path]);
            return '';
        }

        try {
            // Check if GD is available
            if (!function_exists('imagecreatefromstring')) {
                Log::warning('GD library not available, returning raw base64');
                return $this->rawImageToBase64($fullPath);
            }

            // Load the image
            $imageData = file_get_contents($fullPath);
            if ($imageData === false) {
                return '';
            }

            $image = imagecreatefromstring($imageData);
            if ($image === false) {
                Log::warning('Could not create image from string, using raw', ['path' => $path]);
                return $this->rawImageToBase64($fullPath);
            }

            // Get original dimensions
            $origWidth = imagesx($image);
            $origHeight = imagesy($image);

            // ✅ Auto-crop whitespace/transparency
            $image = $this->autoCropImage($image);

            // Get dimensions after crop
            $croppedWidth = imagesx($image);
            $croppedHeight = imagesy($image);

            // ✅ Resize if max dimensions specified
            if ($maxWidth || $maxHeight) {
                $image = $this->resizeImage($image, $croppedWidth, $croppedHeight, $maxWidth, $maxHeight);
            }

            // Convert to PNG with transparency
            ob_start();
            imagepng($image, null, 9); // Max compression
            $processedData = ob_get_clean();
            imagedestroy($image);

            if ($processedData === false) {
                return $this->rawImageToBase64($fullPath);
            }

            $base64 = base64_encode($processedData);

            Log::info('Image processed and converted to base64', [
                'path' => $path,
                'original' => "{$origWidth}x{$origHeight}",
                'cropped' => "{$croppedWidth}x{$croppedHeight}",
                'final' => imagesx($image) . 'x' . imagesy($image),
                'size_kb' => round(strlen($base64) / 1024, 2),
            ]);

            return "data:image/png;base64,{$base64}";
        } catch (\Exception $e) {
            Log::error('Failed to process image', [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);
            return $this->rawImageToBase64($fullPath);
        }
    }

    /**
     * ✅ NEW: Auto-crop transparent/white borders from image
     */
    private function autoCropImage($image)
    {
        $width = imagesx($image);
        $height = imagesy($image);

        // Find bounding box of non-transparent/non-white pixels
        $minX = $width;
        $minY = $height;
        $maxX = 0;
        $maxY = 0;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgba = imagecolorat($image, $x, $y);
                $alpha = ($rgba & 0x7F000000) >> 24;

                // If pixel is not fully transparent and not white
                if ($alpha < 127) {
                    $colors = imagecolorsforindex($image, $rgba);
                    $isWhite = ($colors['red'] > 250 && $colors['green'] > 250 && $colors['blue'] > 250);

                    if (!$isWhite) {
                        if ($x < $minX) $minX = $x;
                        if ($x > $maxX) $maxX = $x;
                        if ($y < $minY) $minY = $y;
                        if ($y > $maxY) $maxY = $y;
                    }
                }
            }
        }

        // Add small padding
        $padding = 5;
        $minX = max(0, $minX - $padding);
        $minY = max(0, $minY - $padding);
        $maxX = min($width - 1, $maxX + $padding);
        $maxY = min($height - 1, $maxY + $padding);

        // If no content found, return original
        if ($minX >= $maxX || $minY >= $maxY) {
            return $image;
        }

        // Crop the image
        $cropWidth = $maxX - $minX + 1;
        $cropHeight = $maxY - $minY + 1;

        $cropped = imagecreatetruecolor($cropWidth, $cropHeight);
        imagealphablending($cropped, false);
        imagesavealpha($cropped, true);
        $transparent = imagecolorallocatealpha($cropped, 0, 0, 0, 127);
        imagefill($cropped, 0, 0, $transparent);

        imagecopy($cropped, $image, 0, 0, $minX, $minY, $cropWidth, $cropHeight);
        imagedestroy($image);

        return $cropped;
    }

    /**
     * ✅ NEW: Resize image maintaining aspect ratio
     */
    private function resizeImage($image, int $origWidth, int $origHeight, ?int $maxWidth, ?int $maxHeight)
    {
        // Calculate new dimensions maintaining aspect ratio
        $ratio = $origWidth / $origHeight;

        if ($maxWidth && $maxHeight) {
            // Fit within both constraints
            if ($origWidth > $maxWidth || $origHeight > $maxHeight) {
                if ($origWidth / $maxWidth > $origHeight / $maxHeight) {
                    $newWidth = $maxWidth;
                    $newHeight = intval($maxWidth / $ratio);
                } else {
                    $newHeight = $maxHeight;
                    $newWidth = intval($maxHeight * $ratio);
                }
            } else {
                return $image; // Already within limits
            }
        } elseif ($maxWidth) {
            if ($origWidth > $maxWidth) {
                $newWidth = $maxWidth;
                $newHeight = intval($maxWidth / $ratio);
            } else {
                return $image;
            }
        } elseif ($maxHeight) {
            if ($origHeight > $maxHeight) {
                $newHeight = $maxHeight;
                $newWidth = intval($maxHeight * $ratio);
            } else {
                return $image;
            }
        } else {
            return $image; // No constraints
        }

        // Create resized image
        $resized = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
        imagefill($resized, 0, 0, $transparent);

        imagecopyresampled(
            $resized,
            $image,
            0,
            0,
            0,
            0,
            $newWidth,
            $newHeight,
            $origWidth,
            $origHeight
        );

        imagedestroy($image);
        return $resized;
    }

    /**
     * ✅ NEW: Fallback for raw image conversion without processing
     */
    private function rawImageToBase64(string $fullPath): string
    {
        try {
            $imageData = file_get_contents($fullPath);
            if ($imageData === false) {
                return '';
            }

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $fullPath);
            finfo_close($finfo);

            $base64 = base64_encode($imageData);
            return "data:{$mimeType};base64,{$base64}";
        } catch (\Exception $e) {
            Log::error('Failed raw image conversion', ['path' => $fullPath, 'error' => $e->getMessage()]);
            return '';
        }
    }

    /**
     * Resolve storage path to absolute filesystem path
     */
    private function resolveImagePath(string $path): ?string
    {
        // Already absolute path
        if (file_exists($path)) {
            return $path;
        }

        // Try as public storage path
        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->path($path);
        }

        // Try without 'public/' prefix
        $cleanPath = str_replace('public/', '', $path);
        if (Storage::disk('public')->exists($cleanPath)) {
            return Storage::disk('public')->path($cleanPath);
        }

        // Try in local disk (for letters/signatures that might be there)
        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->path($path);
        }

        return null;
    }

    /**
     * Regenerate letter PDF with signature after signing
     */
    public function regenerateWithSignature(ConfirmationLetter $letter): void
    {
        try {
            // Re-render the letter content with signature included
            $renderedHtml = $this->renderLetter($letter);

            // Regenerate PDF
            $pdfPath = $this->generatePdf($letter, $renderedHtml);

            // Update the file path (should be the same, but good to confirm)
            $letter->update(['file_path' => $pdfPath]);

            $this->logAction($letter, 'regenerated_with_signature', [
                'regenerated_by' => Auth::id(),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to regenerate letter with signature', [
                'letter_id' => $letter->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Generate PDF with company branding
     */
    public function generatePdf(ConfirmationLetter $letter, string $renderedHtml): string
    {
        $directory = 'letters/' . $letter->employee->employee_number;
        $filename  = $letter->reference_number . '.pdf';
        $fullPath  = $directory . '/' . $filename;

        Storage::disk('local')->makeDirectory($directory);

        // ✅ USE COMPANY SETTINGS FOR PDF METADATA
        $company = CompanySetting::current();

        $pdf = Pdf::loadHtml($renderedHtml)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'defaultFont' => 'sans-serif',
                'isRemoteEnabled' => true,
                'title' => "Confirmation Letter - {$letter->reference_number}",
                'subject' => 'Employment Confirmation',
                'author' => $company->company_name,
                'creator' => 'ConfirmHR',
            ]);

        Storage::disk('local')->put($fullPath, $pdf->output());

        return $fullPath;
    }

    /**
     * Mark existing letters for an employee as outdated.
     */
    public function markExistingLettersOutdated(Employee $employee, string $reason = 'Employee data changed'): void
    {
        $employee->letters()
            ->whereIn('status', ['generated'])
            ->each(function (ConfirmationLetter $letter) use ($reason) {
                $letter->markAsOutdated($reason);
                $this->logAction($letter, 'status_changed', ['status' => 'generated'], ['status' => 'outdated', 'reason' => $reason]);
            });
    }

    /**
     * Log an audit action on a letter.
     */
    public function logAction(
        ConfirmationLetter $letter,
        string $action,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $notes = null
    ): void {
        LetterAuditLog::create([
            'letter_id'  => $letter->id,
            'user_id'    => Auth::id() ?? $letter->generated_by,
            'action'     => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()?->ip(),
            'notes'      => $notes,
        ]);
    }

    /**
     * Generate a unique reference number for a letter.
     */
    public function generateReferenceNumber(Employee $employee): string
    {
        $prefix = strtoupper(substr($employee->department, 0, 3));
        $year   = now()->format('Y');
        $count  = ConfirmationLetter::where('employee_id', $employee->id)->count() + 1;

        return "{$prefix}-{$year}-{$employee->employee_number}-" . str_pad($count, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Update getAvailablePlaceholders to include all new company fields
     */
    public function getAvailablePlaceholders(): array
    {
        return [
            'Employee Info' => [
                '{{employee_name}}'       => 'Full name of the employee',
                '{{employee_first_name}}' => 'First name',
                '{{employee_last_name}}'  => 'Last name',
                '{{employee_number}}'     => 'Employee ID/number',
                '{{employee_email}}'      => 'Employee email address',
                '{{employee_phone}}'      => 'Employee phone number',
                '{{position}}'            => 'Job position/title',
                '{{department}}'          => 'Department name',
                '{{employment_type}}'     => 'Type of employment',
                '{{hire_date}}'           => 'Date of hire (formatted)',
                '{{confirmation_date}}'   => 'Confirmation effective date',
                '{{salary}}'              => 'Formatted salary amount',
            ],
            'Company Info' => [
                '{{company_name}}'         => 'Company trading name',
                '{{company_legal_name}}'   => 'Registered legal name',
                '{{company_address}}'      => 'Street address',
                '{{company_full_address}}' => 'Complete address with city/state',
                '{{company_city}}'         => 'City',
                '{{company_state}}'        => 'State/Province',
                '{{company_postal_code}}'  => 'Postal/ZIP code',
                '{{company_country}}'      => 'Country',
                '{{company_phone}}'        => 'Main phone number',
                '{{company_email}}'        => 'Contact email',
                '{{company_website}}'      => 'Website URL',
                '{{company_registration}}' => 'Registration number',
                '{{company_tax_number}}'   => 'Tax/VAT number',
            ],
            'Company Branding' => [
                '{{company_logo_url}}'    => 'URL to company logo image',
                '{{company_header_url}}'  => 'URL to letterhead header image',
                '{{primary_color}}'       => 'Primary brand color (hex)',
                '{{secondary_color}}'     => 'Secondary brand color (hex)',
            ],
            'Recipient Info' => [
                '{{recipient_name}}'    => 'Letter recipient full name',
                '{{recipient_title}}'   => 'Title (Mr./Mrs./Dr.)',
                '{{recipient_address}}' => 'Recipient mailing address',
                '{{recipient_email}}'   => 'Recipient email',
            ],
            'Letter Meta' => [
                '{{letter_date}}'       => 'Date letter is generated',
                '{{letter_month_year}}' => 'Month and year of letter',
                '{{reference_number}}'  => 'Unique letter reference number',
                '{{current_year}}'      => 'Current calendar year',
                '{{current_month}}'     => 'Current month name',
                '{{current_day}}'       => 'Current day of month',
            ],
            'Signature' => [
                '{{signatory_name}}'       => 'Name of person signing',
                '{{signatory_title}}'      => 'Job title of signatory',
                '{{default_signature_url}}' => 'URL to default signature image',
            ],
        ];
    }
}
