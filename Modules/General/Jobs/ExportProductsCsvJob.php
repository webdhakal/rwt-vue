<?php

namespace Modules\General\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Spatie\SimpleExcel\SimpleExcelWriter;
use Illuminate\Support\Facades\Log;
use Modules\Admin\Entities\User;
use Modules\Ecommerce\Entities\Product;

class ExportProductsCsvJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public string $fileName;
    public $user; // the model that will store media

    public function __construct(User $user, string $fileName)
    {
        $this->user     = $user;
        $this->fileName = $fileName;
    }

    public function handle(): void
    {
        try {
            // Temporary export file
            $directory = storage_path('app/exports');
            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            $filePath = $directory . '/' . $this->fileName;

            // Create writer and add header
            $header = $this->header();
            $writer = SimpleExcelWriter::create($filePath)->addHeader(array_values($header));

            // Write rows
            Product::with('variants')
                ->orderBy('id')
                ->chunk(200, function ($products) use ($writer, $header) {

                    foreach ($products as $product) {
                        $variants = $product->variants;

                        foreach ($variants as $variant) {
                            $writer->addRow($this->orderedRow($header, $this->mapRow($product, $variant)));
                        }
                    }
                });

            $writer->close();

            /** 
             * Attach to Spatie Media Library 
             */
            $media = $this->user
                ->addMedia($filePath)
                ->usingFileName($this->fileName)
                ->toMediaCollection('product_csv', 'media');

            Log::info("Product export completed and saved to media: {$media->id}");
        } catch (\Throwable $e) {
            Log::error("Product export failed: " . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    private function header(): array
    {
        return [
            'id'                => 'id',
            'name'              => 'name',
            'sku'               => 'sku',
            'status'            => 'status',
            // 'short_description' => 'short_description',
            // 'description'       => 'description',
            'attributes'        => 'attributes',
            'price'             => 'price',
            'cost_price'        => 'cost_price',
            'base_price'        => 'base_price',
            'previous_price'    => 'previous_price',
            'cost_per_item'     => 'cost_per_item',
            'unit_weight'       => 'unit_weight',
            'stock'             => 'stock',
        ];
    }

    private function mapRow(Product $product, $variation): array
    {
        return [
            'id'                => $variation?->id,
            'name'              => $product->name,
            'sku'               => $product->sku,
            'status'            => $product->status,
            // 'short_description' => $product->short_description,
            // 'description'       => $product->description,
            'attributes'        => $variation?->name,
            'price'             => $variation?->price,
            'cost_price'        => $variation?->cost_price,
            'base_price'        => $variation?->base_price,
            'cost_per_item'     => $variation?->cost_per_item,
            'previous_price'    => $variation?->previous_price,
            'unit_weight'       => $variation?->unit_weight,
            'stock'             => $variation?->stock,
        ];
    }

    private function orderedRow(array $header, array $row): array
    {
        $ordered = [];
        foreach ($header as $column) {
            $ordered[$column] = $row[$column] ?? '';
        }
        return $ordered;
    }
}
