<?php

namespace App\Console\Commands;

use App\Models\ExamSession;
use App\Models\ExamSessionSnapshot;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneProctoringSnapshots extends Command
{
    protected $signature = 'proctoring:prune';
    protected $description = 'Delete expired and orphaned proctoring snapshots';

    public function handle(): int
    {
        $disk = Storage::disk('local');
        $removed = 0;

        // 1. Saqlash muddatidan eski suratlar.
        $cutoff = now()->subDays((int) config('proctoring.retention_days'));
        ExamSessionSnapshot::where('taken_at', '<', $cutoff)->chunkById(200, function ($snapshots) use ($disk, &$removed) {
            foreach ($snapshots as $snapshot) {
                $disk->delete($snapshot->path);
                $snapshot->delete();
                $removed++;
            }
        });

        // 2. Fayli yo'q qatorlar.
        ExamSessionSnapshot::query()->chunkById(200, function ($snapshots) use ($disk, &$removed) {
            foreach ($snapshots as $snapshot) {
                if (! $disk->exists($snapshot->path)) {
                    $snapshot->delete();
                    $removed++;
                }
            }
        });

        // 3. Sessiyasi yo'q papkalar va qatori yo'q fayllar.
        foreach ($disk->directories('proctoring') as $directory) {
            $sessionId = basename($directory);

            if (! ExamSession::whereKey($sessionId)->exists()) {
                $removed += count($disk->allFiles($directory));
                $disk->deleteDirectory($directory);
                continue;
            }

            $known = ExamSessionSnapshot::where('exam_session_id', $sessionId)->pluck('path')->all();
            foreach ($disk->files($directory) as $file) {
                if (! in_array($file, $known, true)) {
                    $disk->delete($file);
                    $removed++;
                }
            }
        }

        $this->info("O'chirildi: {$removed} surat");

        return self::SUCCESS;
    }
}
