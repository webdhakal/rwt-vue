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
            if (!$request->hasFile('upload')) {
                return response()->json(['message' => 'No file provided.'], 422);
            }

            $uploadedImage = $request->file('upload');

            if (!$uploadedImage->isValid()) {
                return response()->json(['message' => 'Invalid upload.'], 422);
            }

            if (strpos($uploadedImage->getMimeType(), 'image/') !== 0) {
                return response()->json(['message' => 'Only image uploads are allowed.'], 422);
            }

            $extension = $uploadedImage->getClientOriginalExtension() ?: $uploadedImage->extension();
            $fileName = uniqid('img_', true) . ($extension ? ('.' . $extension) : '');

            // Store on the default disk under uploads/
            \Illuminate\Support\Facades\Storage::putFileAs('uploads', $uploadedImage, $fileName);

            $url = route('storage.image', $fileName);

            // Return a payload compatible with both CKEditor 4 and 5
            return response()->json([
                'uploaded' => 1,
                'fileName' => $fileName,
                'url' => $url,
            ]);
        } catch (\Exception $exception) {
            return response()->json(['message' => "Something went wrong, please try again later."], 500);
        }
    }

    public function removeImage(Request $request)
    {
        try {
            $imageName = (string) $request->get('image');
            if ($imageName !== '') {
                \Illuminate\Support\Facades\Storage::delete('uploads/' . $imageName);
            }
            return response()->json(['url' => '']);
        } catch (\Exception $exception) {
            return response()->json(['message' => "Something went wrong, please try again later."], 500);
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
