<?php
// ============================================================
// FILE: app/Jobs/GenerateConfirmationLetterJob.php
// ============================================================
namespace App\Jobs;

use App\Models\ConfirmationLetter;
use App\Services\LetterService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerateConfirmationLetterJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 120; // seconds

    public function __construct(public readonly int $letterId)
    {
    }

    public function handle(LetterService $letterService): void
    {
        $letter = ConfirmationLetter::with(['employee', 'template'])->findOrFail($this->letterId);

        // Avoid re-processing already-generated letters
        if ($letter->status === 'generated') {
            return;
        }

        try {
            $letter->update(['status' => 'generating']);

            // Render the HTML
            $renderedHtml = $letterService->renderLetter($letter);

            // Generate PDF and store it
            $filePath = $letterService->generatePdf($letter, $renderedHtml);

            // Persist final state
            $letter->update([
                'content'      => $renderedHtml,
                'status'       => 'generated',
                'file_path'    => $filePath,
                'file_disk'    => 'local',
                'generated_at' => now(),
                'needs_update' => false,
            ]);

            $letterService->logAction($letter, 'generated', ['status' => 'generating'], ['status' => 'generated']);

            Log::info("Letter generated successfully", ['letter_id' => $letter->id, 'reference' => $letter->reference_number]);

        } catch (Throwable $e) {
            $letter->update(['status' => 'failed']);
            Log::error("Letter generation failed", [
                'letter_id' => $letter->id,
                'error'     => $e->getMessage(),
            ]);
            throw $e; // re-throw so queue can retry
        }
    }

    public function failed(Throwable $exception): void
    {
        ConfirmationLetter::where('id', $this->letterId)
            ->where('status', '!=', 'generated')
            ->update(['status' => 'failed']);

        Log::error("Letter job permanently failed after all retries", [
            'letter_id' => $this->letterId,
            'error'     => $exception->getMessage(),
        ]);
    }
}


