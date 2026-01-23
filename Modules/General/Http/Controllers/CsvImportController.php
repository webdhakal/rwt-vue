<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;
use Modules\General\Jobs\ExportProductsCsvJob;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Ecommerce\Entities\Product;
use Modules\General\Jobs\ProcessCsvJob;
use Modules\General\Services\CsvImportService;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\SimpleExcel\SimpleExcelWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvImportController extends Controller
{
    public function import(Request $request)
    {
        $request->validate([
            'user_id'  => 'required|exists:users,uuid',
            'csv_file' => 'required|file',
        ]);

        $media = $request->auth->addMedia($request->file('csv_file'))
            ->toMediaCollection('csv_files', 'media');

        // Process CSV synchronously and return validation errors if any
        $service = new CsvImportService();
        $result = $service->processCsvImport($media, $request->user_id);

        // If there are validation errors, return them with appropriate status
        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'Import failed',
            ], 422);
        }

        if ($result['has_errors']) {
            return response()->json([
                'success' => false,
                'message' => 'CSV contains validation errors',
                'data' => $result,
            ], 422);
        }

        return $this->successResponse($result);
    }

    public function history()
    {
        $imports = Media::query()
            ->where('collection_name', 'csv_files')
            ->orderBy('created_at', 'desc')
            ->get();

        return $this->successResponse($imports);
    }

    public function exportProductAsync(Request $request)
    {
        // Generate unique filename
        $fileName = 'products_' . now()->format('Y_m_d_H_i_s') . '.csv';

        // Dispatch the job asynchronously
        ExportProductsCsvJob::dispatch($request->auth, $fileName);

        // Return JSON response with filename (used to poll later)
        return response()->json([
            'message' => 'Export started. CSV will be available when ready.',
            'file_name' => $fileName,
        ]);
    }

    // API endpoint to check if CSV is ready
    public function checkExport(Request $request)
    {
        $fileName = Str::before($request->input('file_name'), '.csv');

        $media = $request->auth
            ->getMedia('product_csv')          // returns a Collection
            ->where('name', $fileName)         // filter by name
            ->sortByDesc('created_at')         // sort latest first
            ->first();

        if ($media && file_exists($media->getPath())) {
            return response()->json([
                'ready'    => true,
                'media_id' => $media->id,
                'url'      => route('media.download', $media->id),
            ]);
        }

        return response()->json(['ready' => false]);
    }
}
