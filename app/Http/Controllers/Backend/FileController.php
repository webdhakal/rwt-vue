<?php

namespace App\Http\Controllers\Backend;

use Illuminate\Http\Request;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;


class FileController extends Controller
{
    const DEFAULT_FILE_CACHE_SECONDS = 7 * 24 * 60 * 60; // 7 days
    const LONGER_FILE_CACHE_SECONDS = 30 * 24 * 60 * 60; // 30 days

    private $defaultCache = "public, max-age=" . self::DEFAULT_FILE_CACHE_SECONDS;
    private $longerCache = "public, max-age=" . self::LONGER_FILE_CACHE_SECONDS;

    public function getImage($filename)
    {
        try {
            return Storage::response('uploads' . DIRECTORY_SEPARATOR . $filename);
        } catch (\Exception $exception) {
            abort('404');
        }
    }

    public function uploadImage(Request $request)
    {
        try {
            $uploadedImage = $request->file('upload');
            $fileName = time() . '.' . $uploadedImage->extension();
            $uploadedImage->storeAs('uploads/', $fileName);
            return response()->json(
                [
                    'url' => route('storage.image', $fileName),
                    'fileName' => $fileName
                ]
            );
        } catch (\Exception $exception) {
            return response()->json('Something\'s went wrong, please try again later.', 500);
        }
    }

    public function removeImage(Request $request)
    {
        try {
            $imageName = $request->get('image');
            $imagePath = storage_path('uploads/' . $imageName);
            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
            return response()->json(['url' => '']);
        } catch (\Exception $exception) {
            return response()->json('Something\'s went wrong, please try again later.', 500);
        }
    }

    public function getProductImage($filename = null)
    {
        if (is_null($filename)) {
            abort('404');
        }
        try {
            return Storage::response('/products' . DIRECTORY_SEPARATOR . $filename, null, [
                'Cache-Control' => $this->defaultCache,
            ]);
        } catch (\Exception $exception) {

            abort('404');
        }
    }

    public function getCatImage($filename)
    {
        try {
            return Storage::response('cat_images' . DIRECTORY_SEPARATOR . $filename, null, [
                'Cache-Control' => $this->defaultCache,
            ]);
        } catch (\Exception $exception) {
            abort('404');
        }
    }
}
