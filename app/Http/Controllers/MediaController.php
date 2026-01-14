<?php

namespace App\Http\Controllers;

use App\Base\BaseController as Controller;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaController extends Controller
{
    public function download(Media $media)
    {
        // $disk = $media->disk ?? config('filesystems.default');
        $path = $media->getPath(); // absolute path in storage
        $downloadFileName = $media->name . '.csv';

        if (!file_exists($path)) {
            abort(404, 'File not found');
        }

        return response()
            ->download($path, $downloadFileName)
            ->deleteFileAfterSend(true);
    }

    public function destroy($media)
    {
        Media::whereUuid($media)->delete();
        // return back()->with('success', 'Media removed successfully');
    }
}
