<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Inertia\Inertia;


class ImageController extends Controller
{

    public function show($path, $name)
    {
        try {
            return response()->file(storage_path($path . DIRECTORY_SEPARATOR . $name));

        } catch (\Exception $exception) {
            abort('404');
        }
    }
}
