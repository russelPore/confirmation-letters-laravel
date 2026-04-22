<?php

// ============================================================
// FILE: app/Jobs/ProcessBatchLettersJob.php
// ============================================================
namespace App\Jobs;

use App\Models\ConfirmationLetter;
use App\Models\LetterBatch;
use App\Services\LetterService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessBatchLettersJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 1;
    public int $timeout = 600; // 10 minutes for large batches

    public function __construct(public readonly string $batchId)
    {
    }

    public function handle(LetterService $letterService): void
    {
        $batch = LetterBatch::where('batch_id', $this->batchId)->firstOrFail();
        $batch->update(['status' => 'processing', 'started_at' => now()]);

        $letters = ConfirmationLetter::where('batch_id', $this->batchId)
            ->where('status', 'queued')
            ->with(['employee', 'template'])
            ->get();

        $processed = 0;
        $failed    = 0;

        foreach ($letters as $letter) {
            try {
                $letter->update(['status' => 'generating']);

                $renderedHtml = $letterService->renderLetter($letter);
                $filePath     = $letterService->generatePdf($letter, $renderedHtml);

                $letter->update([
                    'content'      => $renderedHtml,
                    'status'       => 'generated',
                    'file_path'    => $filePath,
                    'generated_at' => now(),
                    'needs_update' => false,
                ]);

                $processed++;

            } catch (Throwable $e) {
                $letter->update(['status' => 'failed']);
                $failed++;
                Log::error("Batch letter failed", [
                    'batch_id'  => $this->batchId,
                    'letter_id' => $letter->id,
                    'error'     => $e->getMessage(),
                ]);
            }

            // Update batch progress after each letter
            $batch->increment('processed_count');
        }

        $batch->update([
            'failed_count'  => $failed,
            'status'        => $failed > 0 && $processed === 0 ? 'failed' : 'completed',
            'completed_at'  => now(),
        ]);

        Log::info("Batch completed", [
            'batch_id'  => $this->batchId,
            'processed' => $processed,
            'failed'    => $failed,
        ]);
    }

    public function failed(Throwable $exception): void
    {
        LetterBatch::where('batch_id', $this->batchId)
            ->update(['status' => 'failed', 'completed_at' => now()]);
    }
}