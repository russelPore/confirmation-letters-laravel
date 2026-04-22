<?php
// ============================================================
// FILE: app/Http/Controllers/LetterController.php
// ============================================================
namespace App\Http\Controllers;

use App\Models\ConfirmationLetter;
use App\Models\Employee;
use App\Models\LetterTemplate;
use App\Services\LetterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class LetterController extends Controller
{
    public function __construct(private LetterService $letterService)
    {
        $this->middleware('auth');
        $this->middleware('permission:view letters')->only(['index', 'show', 'preview', 'download']);
        $this->middleware('permission:generate letters')->only(['store', 'regenerate']);
        $this->middleware('permission:edit letters')->only(['edit', 'update']);
        $this->middleware('permission:delete letters')->only(['destroy']);
    }

    /**
     * List all letters (with filters).
     */
    public function index(Request $request)
    {
        $letters = ConfirmationLetter::with(['employee', 'template', 'generatedBy'])
            ->when($request->status,      fn($q, $v) => $q->where('status', $v))
            ->when($request->employee_id, fn($q, $v) => $q->where('employee_id', $v))
            ->when($request->search, function ($q, $v) {
                $q->whereHas(
                    'employee',
                    fn($eq) =>
                    $eq->where('first_name', 'like', "%{$v}%")
                        ->orWhere('last_name', 'like', "%{$v}%")
                        ->orWhere('employee_number', 'like', "%{$v}%")
                );
            })
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('letters.index', compact('letters'));
    }

    /**
     * Generate a new letter for an employee.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id'       => 'required|exists:employees,id',
            'template_id'       => 'required|exists:letter_templates,id',
            'recipient_name'    => 'nullable|string|max:200',
            'recipient_title'   => 'nullable|string|max:50',
            'recipient_address' => 'nullable|string',
            'recipient_email'   => 'nullable|email',
            'extra_fields'      => 'nullable|array',
            'extra_fields.*.key'   => 'required_with:extra_fields|string',
            'extra_fields.*.value' => 'required_with:extra_fields|string',
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);
        $template = LetterTemplate::findOrFail($validated['template_id']);

        $letter = $this->letterService->queueSingleLetter($employee, $template, $validated);

        return redirect()
            ->route('letters.show', $letter)
            ->with('success', 'Letter queued for generation. It will be ready shortly.');
    }

    /**
     * Show a letter's detail page.
     */
    public function show(ConfirmationLetter $letter)
    {
        $letter->load(['employee', 'template', 'generatedBy', 'auditLogs.user']);
        Log::info("Letter", [$letter]);

        // Track last viewed
        $letter->update(['last_viewed_at' => now()]);
        $this->letterService->logAction($letter, 'viewed');

        return view('letters.show', compact('letter'));
    }

    /**
     * Show the web editor for a letter.
     */
    public function edit(ConfirmationLetter $letter)
    {
        $letter->load(['employee', 'template']);
        $availablePlaceholders = $this->letterService->getAvailablePlaceholders();

        return view('letters.edit', compact('letter', 'availablePlaceholders'));
    }

    /**
     * Save edited letter content.
     */
    public function update(Request $request, ConfirmationLetter $letter)
    {
        $validated = $request->validate([
            'custom_content'    => 'required|string',
            'recipient_name'    => 'nullable|string|max:200',
            'recipient_title'   => 'nullable|string|max:50',
            'recipient_address' => 'nullable|string',
            'recipient_email'   => 'nullable|email',
            'extra_fields'      => 'nullable|array',
        ]);

        $old = $letter->only(['custom_content', 'recipient_name', 'recipient_email']);

        $letter->update([
            'custom_content'    => $validated['custom_content'],
            'recipient_name'    => $validated['recipient_name']    ?? $letter->recipient_name,
            'recipient_title'   => $validated['recipient_title']   ?? $letter->recipient_title,
            'recipient_address' => $validated['recipient_address'] ?? $letter->recipient_address,
            'recipient_email'   => $validated['recipient_email']   ?? $letter->recipient_email,
            'extra_fields'      => $validated['extra_fields']      ?? $letter->extra_fields,
            'needs_update'      => false,
        ]);

        $this->letterService->logAction($letter, 'edited', $old, $letter->fresh()->only(['custom_content', 'recipient_name']));

        // Regenerate PDF with updated content
        if ($letter->status === 'generated') {
            $filePath = $this->letterService->generatePdf($letter, $letter->custom_content);
            $letter->update(['file_path' => $filePath]);
        }

        return redirect()
            ->route('letters.show', $letter)
            ->with('success', 'Letter updated successfully.');
    }

    /**
     * Preview letter HTML in browser.
     */
    public function preview(Request $request, ConfirmationLetter $letter)
    {
        $letter->load('employee', 'template');

        // Use the letter service to render with proper images
        $content = app(\App\Services\LetterService::class)->renderLetter($letter);

        return response($content)
            ->header('Content-Type', 'text/html')
            ->header('X-Frame-Options', 'SAMEORIGIN');
    }

    /**
     * Download letter as PDF.
     */
    public function download(ConfirmationLetter $letter)
    {
        if (! $letter->hasFile()) {
            return back()->with('error', 'PDF not yet generated. Please wait.');
        }

        $this->letterService->logAction($letter, 'downloaded');

        return Storage::disk($letter->file_disk)->download(
            $letter->file_path,
            "{$letter->reference_number}.pdf"
        );
    }

    /**
     * Re-queue a letter for regeneration.
     */
    public function regenerate(ConfirmationLetter $letter)
    {
        $letter->update(['status' => 'queued', 'needs_update' => false]);

        \App\Jobs\GenerateConfirmationLetterJob::dispatch($letter->id)
            ->onQueue('letters');

        return back()->with('success', 'Letter re-queued for generation.');
    }

    public function destroy(ConfirmationLetter $letter)
    {
        if ($letter->hasFile()) {
            Storage::disk($letter->file_disk)->delete($letter->file_path);
        }
        $letter->delete();

        return redirect()
            ->route('letters.index')
            ->with('success', 'Letter deleted.');
    }
}
