<?php

namespace Modules\General\Jobs;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;
use Modules\Admin\Entities\User;
use Modules\Ecommerce\Entities\Product;
use Modules\Ecommerce\Entities\ProductVariant;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\SimpleExcel\SimpleExcelReader;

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
        $filePath = $this->media->getPath();
        $errors = [];
        $warnings = [];
        $processedCount = 0;

        $user = User::whereUuid($this->userId)->first();
        $companyId = $user?->current_site?->id;

        // Validate company exists
        if (!$companyId) {
            throw new \Exception('Company not found for the given user.');
        }

        $reader = SimpleExcelReader::create($filePath)->getRows();

        // Pre-load all variant IDs for validation (more efficient than querying each row)
        $variantIdsFromFile = [];
        $reader->each(function ($row) use (&$variantIdsFromFile) {
            if (!empty($row['id'])) {
                $variantIdsFromFile[] = $row['id'];
            }
        });

        // Reset reader to start
        $reader = SimpleExcelReader::create($filePath)->getRows();

        // Get existing variants in one query
        $existingVariantIds = ProductVariant::whereIn('id', array_filter(array_unique($variantIdsFromFile)))
            ->pluck('id')
            ->toArray();

        $reader->chunk(500)->each(function ($chunk) use (&$errors, &$warnings, &$processedCount, $companyId, $existingVariantIds) {
            $items = [];
            $now = Carbon::now();

            foreach ($chunk as $index => $row) {
                $rowNumber = $index + 2; // +2 because: +1 for header row, +1 for 0-based index

                // Clean empty strings to null
                $row = array_map(fn($value) => $value === '' ? null : $value, $row);

                // if empty string is found set to null
                $variantId = $row['id'] ?? null;

                $price       = $row['price']        ?: null;
                $basePrice   = $row['base_price']    ?: null;
                $costPerItem = $row['cost_per_item'] ?: null;

                $rowErrors = [];
                $rowWarnings = [];

                // Validate required fields
                if (!$variantId) {
                    $rowErrors[] = "Product ID is required";
                } elseif (!in_array($variantId, $existingVariantIds)) {
                    $rowErrors[] = "Variation ID {$variantId} does not exist";
                }

                if (!$price) {
                    $rowErrors[] = "Price is required";
                } elseif (!is_numeric($price) || $price < 0) {
                    $rowErrors[] = "Price must be a positive number";
                }

                // Validate numeric fields
                if ($basePrice && (!is_numeric($basePrice) || $basePrice < 0)) {
                    $rowErrors[] = "Base price must be a positive number";
                }

                if ($costPerItem && (!is_numeric($costPerItem) || $costPerItem < 0)) {
                    $rowErrors[] = "Cost per item must be a positive number";
                }

                // Add warnings for optional fields
                if (!$basePrice) {
                    $rowWarnings[] = "Base price is empty";
                }

                if (!$costPerItem) {
                    $rowWarnings[] = "Cost per item is empty";
                }

                // Add to errors/warnings collections
                if (!empty($rowErrors)) {
                    $errors[$rowNumber] = $rowErrors;
                    continue; // Skip this row if there are errors
                }

                if (!empty($rowWarnings)) {
                    $warnings[$rowNumber] = $rowWarnings;
                }

                // Add valid row for upsert
                $items[] = [
                    'company_id'    => $companyId,
                    'variant_id'    => $variantId,
                    'price'         => (float) $price,
                    'base_price'    => $basePrice ? (float) $basePrice : null,
                    'cost_per_item' => $costPerItem ? (float) $costPerItem : null,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ];

                $processedCount++;
            }

            // Batch upsert valid items
            if (!empty($items)) {
                try {
                    DB::table('company_pricing')->upsert(
                        $items,
                        ['company_id', 'variant_id'],
                        ['price', 'base_price', 'cost_per_item', 'updated_at']
                    );
                } catch (\Exception $e) {
                    throw new \Exception("Database error during upsert: " . $e->getMessage());
                }
            }
        });

        // Store results in session or return them
        $this->storeResults($processedCount, $errors, $warnings);
    }

    private function storeResults(int $processedCount, array $errors, array $warnings): void
    {
        // Store in session for displaying on form
        session()->flash('import_results', [
            'success'      => true,
            'processed'    => $processedCount,
            'total_rows'   => $processedCount + count($errors),
            'errors'       => $errors,
            'warnings'     => $warnings,
            'has_errors'   => !empty($errors),
            'has_warnings' => !empty($warnings),
        ]);
    }
}
