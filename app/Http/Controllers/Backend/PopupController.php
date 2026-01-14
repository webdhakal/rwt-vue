<?php

namespace App\Http\Controllers\Backend;

use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Popup;
use App\Models\Settings;

class PopupController extends Controller
{
    public function index(Request $request)
    {
        $sliders = Popup::latest()->paginate(10)->withQueryString();
        return Inertia::render('Backend/Popup/Index', [
            'sliders' => $sliders,
            'default_slider' => Settings::where('key', 'default_slider')->first()?->value ?? '',
        ]);
    }

    public function setDefaultSlider(Request $request)
    {
        $request->validate([
            'default_slider' => 'nullable|exists:popups,id'
        ]);
        Settings::updateOrCreate(
            ['key' => 'default_slider'],
            ['value' => $request->default_slider]
        );
        return redirect()->back()->with('success', 'Default slider updated successfully');
    }

    public function create()
    {
        // $sliders= Slider::with('slides')->paginate();
        return Inertia::render('Backend/Popup/Create', [
            // 'sliders' => $sliders
        ]);
    }

    public function store(Request $request)
    {
        $this->validate(
            request(),
            [
                "title" => 'required',
                "image" => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
                "mobile_image" => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            ],
        );

        DB::transaction(function () use ($request) {

            if ($request->image instanceof UploadedFile) {
                $filename = explode('.', $request->image->getClientOriginalName())[0];
                $imageName = $filename . '_' . time() . '.' . $request->image->extension();
                $request->image->move(storage_path('popup/'), $imageName);
            }

            if ($request->mobile_image instanceof UploadedFile) {
                $mfilename = explode('.', $request->mobile_image->getClientOriginalName())[0];
                $mimageName = $mfilename . '_' . time() . '.' . $request->mobile_image->extension();
                $request->mobile_image->move(storage_path('popup/'), $mimageName);
            }

            $popup = new Popup();
            $popup->create([
                'image_url' => $imageName ?? null,
                'mobile_image_url' => $mimageName ?? null,
                'title' => $request->title,
                'subtitle' => $request->subtitle,
                'description' => $request->description,
                'button_text' => $request->button_text,
                'button_link' => $request->button_link,
                'status' => $request->status
            ]);
        });

        return redirect()->route('admin.popup')->with('success', 'Popup created successfully');
    }

    public function update(Request $request, $id)
    {
        $this->validate(
            request(),
            [
                "title" => 'required',
            ],
        );

        DB::transaction(
            function () use ($request, $id) {
                $slider = Popup::findOrFail($id);
                if ($request->image instanceof UploadedFile) {
                    $request->validate([
                        'image' => 'image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
                    ]);
                    $filename = explode('.', $request->image->getClientOriginalName())[0];
                    $imageName = $filename . '_' . time() . '.' . $request->image->extension();
                    $request->image->move(storage_path('popup/'), $imageName);
                } else {
                    $imageName = $slider->image_url;
                }

                if ($request->mobile_image instanceof UploadedFile) {
                    $request->validate([
                        'mobile_image' => 'image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
                    ]);
                    $mfilename = explode('.', $request->mobile_image->getClientOriginalName())[0];
                    $mimageName = $mfilename . '_' . time() . '.' . $request->mobile_image->extension();
                    $request->mobile_image->move(storage_path('popup/'), $mimageName);
                } else {
                    $mimageName = $slider->mobile_image_url;
                }
                $dbpayload = [
                    'title' => $request->title,
                    'subtitle' => $request->subtitle,
                    'description' => $request->description,
                    'button_text' => $request->button_text,
                    'button_link' => $request->button_link,
                    'status' => $request->status ?? null,
                    'image_url' => $imageName ?? null,
                    'mobile_image_url' => $mimageName ?? null,
                ];
                $slider->updateOrCreate(
                    ['id' => $id],
                    $dbpayload
                );
            }
        );

        return redirect()->route('admin.popup')->with('success', 'Popup updated successfully');
    }

    public function edit(Request $request, $id)
    {
        $sliders = Popup::find($id);
        return Inertia::render('Backend/Popup/Create', [
            'popups' => $sliders
        ]);
    }

    public function slider_destroy($id)
    {
        $slider = Popup::find($id);
        $slider->delete();
        return redirect()->route('admin.popup')->with('success', 'Popup deleted successfully');
    }
}
