<?php

// ============================================================
// FILE: app/Http/Controllers/DashboardController.php
// ============================================================
namespace App\Http\Controllers;

use App\Models\ConfirmationLetter;
use App\Models\Employee;
use App\Models\LetterBatch;
use App\Models\LetterTemplate;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $stats = [
            'total_employees'   => Employee::count(),
            'on_probation'      => Employee::byStatus('probation')->count(),
            'confirmed'         => Employee::byStatus('confirmed')->count(),
            'letters_generated' => ConfirmationLetter::where('status', 'generated')->count(),
            'letters_pending'   => ConfirmationLetter::whereIn('status', ['pending', 'queued'])->count(),
            'letters_outdated'  => ConfirmationLetter::where('needs_update', true)->count(),
            'letters_failed'    => ConfirmationLetter::where('status', 'failed')->count(),
            'total_templates'   => LetterTemplate::active()->count(),
            'recent_batches'    => LetterBatch::orderByDesc('created_at')->limit(5)->get(),
        ];

        $needsConfirmation = Employee::byStatus('probation')
            ->where('hire_date', '<=', now()->subMonths(3))
            ->with(['letters' => fn($q) => $q->where('status', 'generated')])
            ->limit(10)
            ->get();

        $recentLetters = ConfirmationLetter::with(['employee', 'generatedBy'])
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        return view('dashboard', compact('stats', 'needsConfirmation', 'recentLetters'));
    }
}
