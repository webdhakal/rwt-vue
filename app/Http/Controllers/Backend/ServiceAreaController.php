<?php

namespace App\Http\Controllers\Backend;

use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\ServiceArea;

class ServiceAreaController extends Controller
{
    public function index()
    {
        $sliders = ServiceArea::paginate(10)->withQueryString();
        return Inertia::render('Backend/ServiceArea/Index', [
            'sliders' => $sliders,
        ]);
    }

    public function create()
    {
        return Inertia::render('Backend/ServiceArea/Create');
    }

    public function store(Request $request)
    {
        $this->validate(
            request(),
            [
                "country" => 'required',
                "areas.*.name" => 'required',
            ],
            [],
            [
                'areas.*.name' => 'Service Area Name',
            ] // for nice names
        );

        DB::transaction(function () use ($request) {


            ServiceArea::create([
                'country' => $request->input('country'),
                'area' => $request->input('areas'),
            ]);
        });

        return redirect()->route('admin.servicearea')->with('success', 'Servicearea created successfully');
    }

    public function update(Request $request)
    {
        $this->validate(
            request(),
            [
                "country" => 'required',
                "areas.*.name" => 'required',
            ],
            [],
            [
                'areas.*.name' => 'Service Area Name',
            ] // for nice names
        );

        DB::transaction(
            function () use ($request) {

                $slider = ServiceArea::findOrFail($request->input('servicearea_id'));

                $slider->update([
                    'country' => $request->input('country'),
                    'area' => $request->input('areas'),
                ]);
            }
        );

        return redirect()->route('admin.servicearea')->with('success', 'Servicearea updated successfully');
    }

    public function edit(Request $request, $id)
    {
        $sliders = ServiceArea::find($id);
        return Inertia::render('Backend/ServiceArea/Create', [
            'sliders' => $sliders
        ]);
    }

    public function servicearea_destroy($id)
    {
        $slider = ServiceArea::find($id);
        $slider->delete();
        return redirect()->route('admin.servicearea')->with('success', 'Servicearea deleted successfully');
    }
}
