<?php
// ============================================================
// FILE: app/Http/Controllers/TemplateController.php
// ============================================================
namespace App\Http\Controllers;

use App\Models\LetterTemplate;
use App\Services\LetterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class TemplateController extends Controller
{
    public function __construct(private LetterService $letterService)
    {
        $this->middleware('auth');
        $this->middleware('permission:view templates')->only(['index', 'show', 'preview']);
        $this->middleware('permission:manage templates')->only(['create', 'store', 'edit', 'update', 'destroy', 'duplicate']);
    }

    public function index()
    {
        $templates = LetterTemplate::with('creator')
            ->withCount('letters')
            ->orderByDesc('is_default')
            ->orderByDesc('updated_at')
            ->paginate(12);

        return view('templates.index', compact('templates'));
    }

    public function create()
    {
        $availablePlaceholders = $this->letterService->getAvailablePlaceholders();
        return view('templates.edit', compact('availablePlaceholders'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:200',
            'description' => 'nullable|string',
            'content'     => 'required|string',
            'components'  => 'nullable|json',
            'category'    => 'required|in:confirmation,offer,warning,general',
            'is_default'  => 'boolean',
            'is_active'   => 'boolean',
        ]);

        // Only one default per category
        if (!empty($validated['is_default'])) {
            LetterTemplate::where('category', $validated['category'])
                ->update(['is_default' => false]);
        }

        $template = LetterTemplate::create([
            ...$validated,
            'components'  => $request->components ? json_decode($request->components, true) : null,
            'placeholders' => json_decode($request->content, true) ? null : $this->extractPlaceholders($validated['content']),
            'created_by'  => Auth::id(),
            'updated_by'  => Auth::id(),
        ]);

        return redirect()
            ->route('templates.show', $template)
            ->with('success', "Template '{$template->name}' created.");
    }

    public function show(LetterTemplate $template)
    {
        $template->load('creator');
        $availablePlaceholders = $this->letterService->getAvailablePlaceholders();
        return view('templates.show', compact('template', 'availablePlaceholders'));
    }

    public function edit(LetterTemplate $template)
    {
        $availablePlaceholders = $this->letterService->getAvailablePlaceholders();
        return view('templates.edit', compact('template', 'availablePlaceholders'));
    }

    public function update(Request $request, LetterTemplate $template)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:200',
            'description' => 'nullable|string',
            'content'     => 'required|string',
            'components'  => 'nullable|string',
            'category'    => 'required|in:confirmation,offer,warning,general',
            'is_default'  => 'boolean',
            'is_active'   => 'boolean',
        ]);

        if (!empty($validated['is_default'])) {
            LetterTemplate::where('category', $validated['category'])
                ->where('id', '!=', $template->id)
                ->update(['is_default' => false]);
        }

        $template->update([
            ...$validated,
            'components'   => $request->components ? json_decode($request->components, true) : null,
            'placeholders' => $this->extractPlaceholders($validated['content']),
            'updated_by'   => Auth::id(),
        ]);

        return redirect()
            ->route('templates.show', $template)
            ->with('success', 'Template updated.');
    }

    public function duplicate(LetterTemplate $template)
    {
        $copy = $template->replicate(['is_default']);
        $copy->name       = $template->name . ' (Copy)';
        $copy->slug       = null;
        $copy->is_default = false;
        $copy->created_by = Auth::id();
        $copy->updated_by = Auth::id();
        $copy->save();

        return redirect()
            ->route('templates.edit', $copy)
            ->with('success', 'Template duplicated. You can now edit the copy.');
    }

    public function preview(Request $request, LetterTemplate $template)
    {
        $company = \App\Models\CompanySetting::current();

        $content = $template->content;

        // Helper function to convert images to base64
        $imageToBase64 = function ($path) {
            if (!$path) return '';

            $fullPath = null;
            if (file_exists($path)) {
                $fullPath = $path;
            } elseif (Storage::disk('public')->exists($path)) {
                $fullPath = Storage::disk('public')->path($path);
            } else {
                $cleanPath = str_replace('public/', '', $path);
                if (Storage::disk('public')->exists($cleanPath)) {
                    $fullPath = Storage::disk('public')->path($cleanPath);
                }
            }

            if (!$fullPath || !file_exists($fullPath)) {
                return '';
            }

            $imageData = file_get_contents($fullPath);
            if ($imageData === false) return '';

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $fullPath);
            finfo_close($finfo);

            return "data:{$mimeType};base64," . base64_encode($imageData);
        };

        // Sample data for preview with base64 images
        $sampleData = [
            'employee_name'         => 'John Doe',
            'employee_first_name'   => 'John',
            'employee_last_name'    => 'Doe',
            'employee_number'       => 'EMP-001',
            'employee_email'        => 'john.doe@example.com',
            'employee_phone'        => '+27 11 123 4567',
            'position'              => 'Senior Developer',
            'department'            => 'Engineering',
            'employment_type'       => 'Full Time',
            'hire_date'             => now()->subMonths(6)->format('d F Y'),
            'confirmation_date'     => now()->format('d F Y'),
            'salary'                => 'R 45,000.00',
            'company_name'          => $company->company_name,
            'company_legal_name'    => $company->company_legal_name ?? $company->company_name,
            'company_address'       => $company->address,
            'company_full_address'  => $company->full_address,
            'company_city'          => $company->city ?? '',
            'company_state'         => $company->state ?? '',
            'company_postal_code'   => $company->postal_code ?? '',
            'company_country'       => $company->country,
            'company_phone'         => $company->phone ?? '',
            'company_email'         => $company->email ?? '',
            'company_website'       => $company->website ?? '',
            'company_registration'  => $company->registration_number ?? '',
            'company_tax_number'    => $company->tax_number ?? '',

            // ✅ FIXED: Use base64 for images
            'company_logo_url'      => $imageToBase64($company->logo_path),
            'company_header_url'    => $imageToBase64($company->header_image_path),
            'primary_color'         => $company->primary_color,
            'secondary_color'       => $company->secondary_color,

            'letter_date'           => now()->format('d F Y'),
            'letter_month_year'     => now()->format('F Y'),
            'reference_number'      => 'ENG-2024-EMP001-001',
            'recipient_name'        => 'John Doe',
            'recipient_title'       => 'Mr.',
            'recipient_address'     => $company->address,
            'recipient_email'       => 'john.doe@example.com',
            'current_year'          => now()->year,
            'signatory_name'        => $company->default_signatory_name ?? 'HR Manager',
            'signatory_title'       => $company->default_signatory_title ?? 'Human Resources',
            'default_signature_url' => $imageToBase64($company->default_signature_path),
        ];

        // Replace placeholders
        foreach ($sampleData as $key => $value) {
            $content = str_replace("{{{$key}}}", $value, $content);
            $content = str_replace("{{$key}}", $value, $content);
        }

        return response($content)
            ->header('Content-Type', 'text/html');
    }

    public function destroy(LetterTemplate $template)
    {
        if ($template->letters()->count() > 0) {
            return back()->with('error', 'Cannot delete a template that has been used to generate letters.');
        }
        $template->delete();
        return redirect()->route('templates.index')->with('success', 'Template deleted.');
    }

    private function extractPlaceholders(string $content): array
    {
        preg_match_all('/\{\{(\w+)\}\}/', $content, $matches);
        return array_unique($matches[1] ?? []);
    }
}
