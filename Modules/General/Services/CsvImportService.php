<?php

namespace Modules\General\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Admin\Entities\User;
use Modules\Ecommerce\Entities\ProductVariant;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\SimpleExcel\SimpleExcelReader;

class CsvImportService
{
    public function processCsvImport(Media $media, string $userId): array
    {
        $filePath = $media->getPath();
        $errors = [];
        $warnings = [];
        $processedCount = 0;

        $user = User::whereUuid($userId)->first();
        $companyId = $user?->current_site?->id;

        // Validate company exists
        if (!$companyId) {
            return [
                'success' => false,
                'message' => 'Company not found for the given user.',
                'errors' => [],
                'warnings' => [],
                'processed' => 0,
                'total_rows' => 0,
            ];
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
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ];

                $processedCount++;
            }

            // Batch upsert valid items
            if (!empty($items)) {
                try {
                    foreach ($items as $item) {
                        DB::table('company_pricing')->updateOrInsert(
                            [
                                'company_id' => $item['company_id'],
                                'variant_id' => $item['variant_id'],
                            ],
                            [
                                'price' => $item['price'],
                                'updated_at' => $item['updated_at'],
                            ]
                        );
                    }
                } catch (\Exception $e) {
                    throw new \Exception("Database error during upsert: " . $e->getMessage());
                }
            }
        });

        return [
            'success'      => true,
            'processed'    => $processedCount,
            'total_rows'   => $processedCount + count($errors),
            'errors'       => $errors,
            'warnings'     => $warnings,
            'has_errors'   => !empty($errors),
            'has_warnings' => !empty($warnings),
        ];
    }
}
