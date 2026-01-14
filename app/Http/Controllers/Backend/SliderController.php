<?php

namespace App\Http\Controllers\Backend;

use Inertia\Inertia;
use App\Models\Slider;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Settings;

class SliderController extends Controller
{
    public function index()
    {
        $sliders = Slider::with('slides')->paginate(10)->withQueryString();
        return Inertia::render('Backend/Sliders/Index', [
            'sliders' => $sliders,
            'default_slider' =>  Settings::where('key', 'default_slider')->first()->value ?? "",
        ]);
    }

    public function create()
    {
        // $sliders= Slider::with('slides')->paginate();
        return Inertia::render('Backend/Sliders/Create', [
            // 'sliders' => $sliders
        ]);
    }

    public function store(Request $request)
    {
        $this->validate(
            request(),
            [
                "name" => 'required',
                "slides.*.image" => 'required',
                "slides.*.mobile_image" => 'required',
            ],
            [],
            [
                'slides.*.image' => 'featured image for desktop',
                'slides.*.mobile_image' => 'featured image for mobile',
            ] // for nice names
        );

        DB::transaction(function () use ($request) {


            $slider = Slider::create([
                'name' => $request->input('name'),
            ]);


            for ($i = 0; $i < count($request->slides); $i++) {

                $filename = explode('.', $request->slides[$i]['image']->getClientOriginalName())[0];
                $imageName = $filename . '_' . time() . '.' . $request->slides[$i]['image']->extension();

                $mobileFileName = explode('.', $request->slides[$i]['mobile_image']->getClientOriginalName())[0];
                $mobileImageName = $mobileFileName . '_' . time() . '.' . $request->slides[$i]['mobile_image']->extension();

                $request->slides[$i]['image']->move(storage_path('sliders/'), $imageName);
                $request->slides[$i]['mobile_image']->move(storage_path('sliders/'), $mobileImageName);
                $slider->slides()->create([
                    'image' => $imageName,
                    'mobile_image' => $mobileImageName,
                    'title' => $request->slides[$i]['title'],
                    'body' => $request->slides[$i]['body'],
                    'button_text' => $request->slides[$i]['button_text'],
                    'link' => $request->slides[$i]['link'],
                    'sortorder' => $request->slides[$i]['sortorder'] ?? 1,
                ]);
            }
        });

        return redirect()->route('admin.slider')->with('success', 'Slider created successfully');
    }

    public function update(Request $request)
    {
        $this->validate(
            request(),
            [
                "slides.*.image" => 'required',
                "slides.*.mobile_image" => 'required',
                "name" => 'required',
                "slider_id" => 'required',
            ],
            [],
            [
                'slides.*.image' => 'featured image for Desktop',
                'slides.*.mobile_image' => 'featured image for mobile'
            ],
        );

        DB::transaction(
            function () use ($request) {

                $slider = Slider::findOrFail($request->input('slider_id'));

                $slider->update([
                    'name' => $request->input('name'),
                    'status' => $request->input('status'),
                ]);

                $existing_slides_ids = [];
                for ($i = 0; $i < count($request->slides); $i++) {
                    if ($request->slides[$i]['image'] instanceof UploadedFile) {
                        $filename = explode('.', $request->slides[$i]['image']->getClientOriginalName())[0];
                        $imageName = $filename . '_' . time() . '.' . $request->slides[$i]['image']->extension();

                        $request->slides[$i]['image']->move(storage_path('sliders/'), $imageName);
                    } else {
                        $imageName = null;
                    }
                    if ($request->slides[$i]['mobile_image'] instanceof UploadedFile) {
                        $mobileFileName = explode('.', $request->slides[$i]['mobile_image']->getClientOriginalName())[0];
                        $mobileImageName = $mobileFileName . '_' . time() . '.' . $request->slides[$i]['mobile_image']->extension();

                        $request->slides[$i]['mobile_image']->move(storage_path('sliders/'), $mobileImageName);
                    } else {
                        $mobileImageName = null;
                    }

                    $dbpayload = [
                        'title' => $request->slides[$i]['title'],
                        'body' => $request->slides[$i]['body'],
                        'button_text' => $request->slides[$i]['button_text'],
                        'link' => $request->slides[$i]['link'],
                        'sortorder' => $request->slides[$i]['sortorder'] ?? 1,
                        'status' => $request->slides[$i]['status'] ?? null,
                    ];

                    if ($imageName) {
                        $dbpayload['image'] = $imageName;
                    }
                    if ($mobileImageName) {
                        $dbpayload['mobile_image'] = $mobileImageName;
                    }

                    $retSlides = $slider->slides()->updateOrCreate(
                        ['id' => $request->slides[$i]['id'] ?? null],
                        $dbpayload
                    );

                    $existing_slides_ids[] = $retSlides->id;
                }
                // Deleting unused images
                $slider->slides()->whereNotIn('id', $existing_slides_ids)->delete();
            }
        );

        return redirect()->route('admin.slider')->with('success', 'Slider updated successfully');
    }

    public function edit(Request $request, $id)
    {
        $sliders = Slider::with('slides')->find($id);
        return Inertia::render('Backend/Sliders/Create', [
            'sliders' => $sliders
        ]);
    }

    public function slider_destroy($id)
    {
        $slider = Slider::find($id);
        $slider->slides()->delete();
        $slider->delete();
        return redirect()->route('admin.slider')->with('success', 'Slider deleted successfully');
    }

    public function changeDefaultSlider(Request $request)
    {
        $slider_id = $request->input('slider_id');
        $slider = Slider::find($slider_id)->id ?? null;
        Settings::updateOrCreate(
            ['key' => 'default_slider'],
            ['value' => $slider]
        );
        return redirect()->route('admin.slider')->with('success', 'Default slider updated.');
    }
}
