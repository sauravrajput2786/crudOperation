<?php

namespace App\Jobs;

use App\Events\CsvExportCompleted;
use App\Events\CsvExportProgress;
use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class ExportStudentsCsvJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // Job agar fail ho toh 3 baar retry karega
    public int $tries = 3;

    // 10 minute mein complete nahi hua toh timeout
    public int $timeout = 600;

    public function __construct(
        public int    $userId,
        public string $jobId
    ) {}

    public function handle(): void
    {
        $chunkSize  = 500;
        $total      = Student::count();
        $processed  = 0;
        $filename   = 'exports/students_' . $this->jobId . '.csv';

        // Storage mein file banao
        $tempPath = storage_path('app/' . $filename);

        // Directory exist nahi toh banao
        if (!is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        $file = fopen($tempPath, 'w');

        // CSV Header row
        fputcsv($file, ['ID', 'Name', 'Email', 'Course', 'Role', 'Status', 'Created At']);

        // Chunk se data load karo — kabhi bhi poora data memory mein nahi aayega
        Student::orderBy('id')
            ->select('id', 'name', 'email', 'course', 'role', 'status', 'created_at')
            ->chunk($chunkSize, function ($students) use ($file, $total, &$processed) {

                foreach ($students as $student) {
                    fputcsv($file, [
                        $student->id,
                        $student->name,
                        $student->email,
                        $student->course,
                        $student->role,
                        $student->status,
                        $student->created_at->format('d-m-Y H:i:s'),
                    ]);
                    $processed++;
                }

                // Har chunk ke baad progress broadcast karo
                $progress = $total > 0 ? (int) round(($processed / $total) * 100) : 100;

                broadcast(new CsvExportProgress(
                    userId:    $this->userId,
                    jobId:     $this->jobId,
                    progress:  $progress,
                    processed: $processed,
                    total:     $total
                ));
            });

        fclose($file);

        // File ko public storage mein move karo taaki download ho sake
        $publicPath = 'exports/students_' . $this->jobId . '.csv';
        Storage::disk('public')->put($publicPath, file_get_contents($tempPath));

        // Temp file delete karo
        @unlink($tempPath);

        // Download URL banao
        $downloadUrl = Storage::disk('public')->url($publicPath);

        // Completion event broadcast karo
        broadcast(new CsvExportCompleted(
            userId:      $this->userId,
            jobId:       $this->jobId,
            downloadUrl: $downloadUrl,
            totalRows:   $processed
        ));
    }

    // Job fail ho toh
    public function failed(\Throwable $exception): void
    {
        \Log::error('CSV Export failed for user ' . $this->userId . ': ' . $exception->getMessage());
    }
}