<?php
// File: app/Http/Controllers/LetterWorkflowController.php

namespace App\Http\Controllers;

use App\Models\ConfirmationLetter;
use App\Models\Signature;
use App\Notifications\LetterSubmittedForReview;
use App\Notifications\LetterApproved;
use App\Notifications\LetterRejected;
use App\Notifications\LetterSigned;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LetterWorkflowController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Submit letter for review
     */
    public function submitForReview(ConfirmationLetter $letter)
    {
        $this->authorize('update', $letter);

        if ($letter->workflow_status !== 'draft') {
            return back()->with('error', 'Letter can only be submitted from draft status.');
        }

        DB::transaction(function () use ($letter) {
            $letter->update([
                'workflow_status'          => 'pending_review',
                'submitted_for_review_at'  => now(),
            ]);

            // Notify reviewers (HR Managers)
            $reviewers = \App\Models\User::role('hr_manager')->get();
            foreach ($reviewers as $reviewer) {
                $reviewer->notify(new LetterSubmittedForReview($letter));
            }
        });

        return back()->with('success', 'Letter submitted for review.');
    }

    /**
     * Approve letter (HR Manager)
     */
    public function approve(Request $request, ConfirmationLetter $letter)
    {
        if (!Auth::user()->canManageHR()) {
            abort(403, 'Only HR Managers can approve letters.');
        }

        if ($letter->workflow_status !== 'pending_review') {
            return back()->with('error', 'Letter must be in pending review status.');
        }

        $validated = $request->validate([
            'review_notes' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($letter, $validated) {
            $letter->update([
                'workflow_status' => 'approved',
                'approver_id'     => Auth::id(),
                'approved_at'     => now(),
                'reviewed_at'     => now(),
                'review_notes'    => $validated['review_notes'] ?? null,
            ]);

            // Notify creator
            $letter->generatedBy->notify(new LetterApproved($letter));
        });

        return back()->with('success', 'Letter approved successfully.');
    }

    /**
     * Reject letter
     */
    public function reject(Request $request, ConfirmationLetter $letter)
    {
        if (!Auth::user()->canManageHR()) {
            abort(403, 'Only HR Managers can reject letters.');
        }

        if ($letter->workflow_status !== 'pending_review') {
            return back()->with('error', 'Letter must be in pending review status.');
        }

        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ]);

        DB::transaction(function () use ($letter, $validated) {
            $letter->update([
                'workflow_status'   => 'rejected',
                'reviewer_id'       => Auth::id(),
                'rejected_at'       => now(),
                'reviewed_at'       => now(),
                'rejection_reason'  => $validated['rejection_reason'],
            ]);

            // Notify creator
            $letter->generatedBy->notify(new LetterRejected($letter, $validated['rejection_reason']));
        });

        return back()->with('success', 'Letter rejected.');
    }

    /**
     * Sign letter with digital signature
     */
    public function sign(Request $request, ConfirmationLetter $letter)
    {
        if (!Auth::user()->canManageHR()) {
            abort(403, 'Only HR Managers can sign letters.');
        }

        if ($letter->workflow_status !== 'approved') {
            return back()->with('error', 'Letter must be approved before signing.');
        }

        $validated = $request->validate([
            'signature_id' => 'required|exists:signatures,id',
        ]);

        $signature = Signature::findOrFail($validated['signature_id']);

        if ($signature->user_id !== Auth::id()) {
            abort(403, 'You can only use your own signatures.');
        }

        if (!$signature->is_active) {
            return back()->with('error', 'This signature is not active.');
        }

        DB::transaction(function () use ($letter, $signature) {
            // ✅ IMPORTANT: Store the signature path directly (already in public storage)
            $signaturePath = $signature->signature_path;

            \Log::info('Signing letter', [
                'letter_id' => $letter->id,
                'signature_id' => $signature->id,
                'signature_path' => $signaturePath,
                'signature_exists' => Storage::disk('public')->exists($signaturePath),
            ]);

            // Update letter with signature info
            $letter->update([
                'workflow_status' => 'signed',
                'signer_id'       => Auth::id(),
                'signed_at'       => now(),
                'signature_path'  => $signaturePath, // Store the path directly
                'signature_hash'  => hash_file('sha256', Storage::disk('public')->path($signaturePath)),
                'signature_method' => $signature->signature_type,
            ]);

            // ✅ Regenerate PDF with the signature embedded
            try {
                app(\App\Services\LetterService::class)->regenerateWithSignature($letter);
            } catch (\Exception $e) {
                \Log::error('Failed to regenerate letter with signature', [
                    'letter_id' => $letter->id,
                    'error' => $e->getMessage(),
                ]);
                throw $e;
            }

            // Notify employee if they have a user account
            if ($letter->employee->user) {
                $letter->employee->user->notify(new \App\Notifications\LetterSigned($letter));
            }
        });

        return back()->with('success', 'Letter signed successfully!');
    }

    /**
     * Return letter to draft for corrections
     */
    public function returnToDraft(ConfirmationLetter $letter)
    {
        if (!Auth::user()->canManageHR() && $letter->generated_by !== Auth::id()) {
            abort(403);
        }

        if (!in_array($letter->workflow_status, ['pending_review', 'rejected'])) {
            return back()->with('error', 'Cannot return this letter to draft.');
        }

        $letter->update([
            'workflow_status'   => 'draft',
            'reviewer_id'       => null,
            'reviewed_at'       => null,
            'rejection_reason'  => null,
        ]);

        return back()->with('success', 'Letter returned to draft for corrections.');
    }

    /**
     * Cancel letter
     */
    public function cancel(Request $request, ConfirmationLetter $letter)
    {
        $this->authorize('delete', $letter);

        $validated = $request->validate([
            'cancellation_reason' => 'required|string|max:500',
        ]);

        $letter->update([
            'workflow_status'  => 'cancelled',
            'rejection_reason' => $validated['cancellation_reason'], // Reuse field
        ]);

        return back()->with('success', 'Letter cancelled.');
    }
}
