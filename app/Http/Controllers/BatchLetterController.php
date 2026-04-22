<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\LetterBatch;
use App\Models\LetterTemplate;
use App\Services\LetterService;
use Illuminate\Http\Request;

class BatchLetterController extends Controller
{
    public function __construct(private LetterService $letterService)
    {
        $this->middleware(['auth', 'permission:generate letters']);
    }

    public function index()
    {
        $batches = LetterBatch::with(['creator', 'template'])
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('batches.index', compact('batches'));
    }

    public function create()
    {
        $templates  = LetterTemplate::active()->get();
        $employees  = Employee::byStatus('probation')->orderBy('last_name')->get();
        $departments = Employee::distinct()->pluck('department')->sort()->values();

        return view('batches.create', compact('templates', 'employees', 'departments'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'batch_name'   => 'nullable|string|max:200',
            'template_id'  => 'required|exists:letter_templates,id',
            'employee_ids' => 'required|array|min:1',
            'employee_ids.*' => 'exists:employees,id',
        ]);

        $template = LetterTemplate::findOrFail($validated['template_id']);

        $batch = $this->letterService->queueBatchLetters(
            $validated['employee_ids'],
            $template,
            $validated['batch_name'] ?? ''
        );

        return redirect()
            ->route('batches.show', $batch)
            ->with('success', "Batch '{$batch->name}' queued with {$batch->total_count} letters.");
    }

    public function show(LetterBatch $batch)
    {
        $batch->load(['creator', 'template']);
        $letters = $batch->letters()
            ->with('employee')
            ->orderBy('status')
            ->paginate(20);

        return view('batches.show', compact('batch', 'letters'));
    }
}