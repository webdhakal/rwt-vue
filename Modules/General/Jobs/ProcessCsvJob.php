<?php

namespace Modules\General\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Modules\General\Services\CsvImportService;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ProcessCsvJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(public Media $media, public string $userId) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $service = new CsvImportService();
        $result = $service->processCsvImport($this->media, $this->userId);

        // Store results in session for displaying on form
        session()->flash('import_results', $result);
    }
}
