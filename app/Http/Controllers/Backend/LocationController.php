<?php

namespace App\Http\Controllers\Backend;

use Exception;
use Inertia\Inertia;
use App\Models\Location;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class LocationController extends Controller
{
    public function index(Request $request)
    {
        $query = Location::query();

        if (request()->has(['search'])) {
            $searchVal = '%' . request('search') . '%';
            $query->where('name', 'LIKE', $searchVal)
                ->orWhere('phone', 'LIKE', $searchVal)
                ->orWhere('email', 'LIKE', $searchVal)
                ->orWhere('address', 'LIKE', $searchVal);
        }

        $query->orderBy('sort_order', 'asc');

        return Inertia::render(
            'Backend/Location/Index',
            [
                'locations' => $query->paginate(),
                'filters' => request()->all(['search']),
            ]
        );
    }

    public function store(Request $request)
    {
        try {
            Location::create([
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
                'address' => $request->address,
                'website' => $request->website,
                'mapurl' => $request->mapurl,
                'sort_order' => $request->sort_order,
                'status' => $request->status,
            ]);
        } catch (Exception $e) {
            return redirect()->route('admin.location')->with('error', 'Location create failed.');
        }
        return redirect()->route('admin.location')->with('success', 'Location created.');
    }

    public function update(Request $request, $id)
    {
        try {
            $dfield = Location::find($id);


            $dfield->update([
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
                'address' => $request->address,
                'website' => $request->website,
                'mapurl' => $request->mapurl,
                'sort_order' => $request->sort_order,
                'status' => $request->status,
            ]);
        } catch (Exception $e) {
            return redirect()->route('admin.location')->with('error', 'Location update failed.');
        }
        return redirect()->route('admin.location')->with('success', 'Location updated.');
    }

    public function destroy(Request $request, $id)
    {
        try {
            Location::findOrFail($id)->delete();
        } catch (Exception $e) {
            return redirect()->route('admin.location')->with('error', 'Location deleted failed.');
        }
        return redirect()->route('admin.location')->with('success', 'Location deleted.');
    }
}
