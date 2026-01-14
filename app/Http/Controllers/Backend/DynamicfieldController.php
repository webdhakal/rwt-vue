<?php

namespace App\Http\Controllers\Backend;

use Inertia\Inertia;
use PHPUnit\Exception;
use App\Models\Dynamicfield;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;


class DynamicfieldController extends Controller
{
    public function index(Request $request)
    {
        $query = Dynamicfield::query();

        if (request()->has(['search'])) {
            $searchVal = '%' . request('search') . '%';
            $query->where('group', 'LIKE', $searchVal)
                ->orWhere('key', 'LIKE', $searchVal);
        }

        return Inertia::render(
            'Backend/Dynamicfield/Index',
            [
                'dynamicfield' => $query->paginate(),
                'filters' => request()->all(['search']),
            ]
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            'group' => 'required',
            'key' => 'required|unique:dynamicfields',
            'value' => 'required',
        ]);

        try {
            Dynamicfield::create([
                'group' => $request->group,
                'key' => $request->key,
                'value' => $request->value,
            ]);
        } catch (Exception $e) {
            return redirect()->route('admin.dynamicfield')->with('error', 'Field created failed.');
        }
        return redirect()->route('admin.dynamicfield')->with('success', 'Field created.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'group' => 'required',
            'key' => 'required|unique:dynamicfields,key,' . $id,
            'value' => 'required',
        ]);

        try {
            $dfield = Dynamicfield::find($id);


            $dfield->update([
                'group' => $request->group,
                'key' => $request->key,
                'value' => $request->value,
            ]);
        } catch (Exception $e) {
            return redirect()->route('admin.dynamicfield')->with('error', 'Field updated failed.');
        }
        return redirect()->route('admin.dynamicfield')->with('success', 'Field updated.');
    }

    public function destroy(Request $request, $id)
    {
        try {
            Dynamicfield::findOrFail($id)->delete();
        } catch (Exception $e) {
            return redirect()->route('admin.dynamicfield')->with('error', 'Field deleted failed.');
        }
        return redirect()->route('admin.dynamicfield')->with('success', 'Field deleted.');
    }
}
