<?php

namespace App\Http\Controllers\Admin;

use Exception;
use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Models\AreaGroupList;
use App\Http\Controllers\Controller;
use Modules\General\Entities\City;

class AreaGroupController extends Controller
{
    public function index(Request $request)
    {
        $query = City::with(['areas', 'groups.areas'])
            ->withCount('areas')
            ->orderBy('status', 'desc')
            ->orderBy('areas_count', 'desc')
            ->orderBy('name', 'asc');
        if (request()->has(['search'])) {
            $query->where('name', 'LIKE', '%' . request('search') . '%')
                ->orWhereHas('areas', function ($q) {
                    $q->where('name', 'LIKE', '%' . request('search') . '%')
                        ->orWhere('tags', 'LIKE', '%' . request('search') . '%');
                });
        }


        return Inertia::render(
            'Admin/Area/Index',
            [
                'areas' => $query->get(),
                'default_charge' => get_static_option('default_delivery_charge') ?? null,
                'filters' => request()->all(['search', 'field', 'direction']),
            ]
        );
    }

    public function addCity(Request $request)
    {
        $request->validate([
            'name' => 'required|regex:/^[^,]*$/'
        ]);

        try {
            City::updateOrCreate(['name' => ucfirst($request->name)]);
        } catch (\Exception $exception) {
            return redirect()->back()->with('error', 'Something\'s went wrong, please try again later.');
        }
        return redirect()->back()->with('success', 'City Successfully Added');
    }

    public function addArea(Request $request)
    {
        $request->validate([
            'name' => 'required|regex:/^[^,]*$/',
            'city_id' => 'required'
        ]);

        try {
            $area = $request->name;
            Area::updateOrCreate(['name' => ucfirst($area), 'city_id' => $request->city_id]);
        } catch (\Exception $exception) {
            return redirect()->back()->with('error', 'Something\'s went wrong, please try again later.');
        }
        return
            redirect()->back()->with('success', 'Area Successfully Added');
    }

    public function storeOrUpdateGroup(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'delivery_charge' => 'required|Numeric',
            'city_id' => 'required',
            'checked_areas' => 'required|array',
            'group_id' => 'nullable|exists:area_group,id'
        ]);

        try {
            if (!($request->group_id ?? false)) {
                $areaGroup = AreaGroup::create(
                    [
                        'name' => ucfirst($request->name),
                        'city_id' => $request->city_id,
                        'delivery_charge' => $request->delivery_charge,
                    ]
                );
            } else {
                $areaGroup = AreaGroup::findOrfail($request->group_id);
                $areaGroup->update(
                    [
                        'name' => ucfirst($request->name),
                        'delivery_charge' => $request->delivery_charge,
                    ]
                );
            }
            $areaGroup->areas()->sync($request->checked_areas);
        } catch (\Exception $exception) {
            return response('Something\'s went wrong, please try again later.', 400);
        }
        return redirect()->back()->with('success', 'Area Group Updated');
    }


    public function status()
    {
        try {
            if (request('status') == 1) {
                $default_charge = Option::where('key', 'default_delivery_charge')->first()->value ?? null;
                $area_group_count = AreaGroup::where('city_id', request('city_id'))->count();

                if (!($default_charge != null || $area_group_count)) {
                    return redirect()->back()->with(['error' => 'City has no Area Group or Default Charge', 'data' => false]);
                }
            }
            City::where('id', request('city_id'))
                ->update(['status' => request('status')]);
        } catch (\Exception $exception) {
            return redirect()->back()->with(['error' => 'Something\'s went wrong, please try again later.', 'data' => false]);
        }
        return redirect()->back()->with(['success' => 'City Status Updated', 'data' => request('status') ? true : false]);
    }
    public function status_store(Request $request)
    {
        try {
            $status_id = $request->status_id;
            $cities = $request->cities;
            foreach ($cities as $city) {
                $selected = City::find($city);
                if ($selected) {
                    $selected->status = $status_id;
                    $selected->save();
                }
            }
            return redirect()->back()
                ->with('success', 'Status Change Success.');
        } catch (Exception $exception) {
        }
    }

    public function delete($id)
    {
        try {
            AreaGroupList::where('area_group_id', $id)
                ->delete();
            AreaGroup::where('id', $id)
                ->delete();
        } catch (\Exception $exception) {
            return redirect()->back()->with('error', 'Something\'s went wrong, please try again later.');
        }
        return redirect()->back()->with('success', 'Area group deleted');
    }
}
