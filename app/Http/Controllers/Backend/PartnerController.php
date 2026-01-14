<?php

namespace App\Http\Controllers\Backend;

use Inertia\Inertia;
use PHPUnit\Exception;
use App\Models\Partner;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use App\Http\Controllers\Controller;


class PartnerController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'direction' => ['in:asc,desc'],
            'field' => ['in:title'],
            'status' => ['nullable', 'in:0,1,2'],
        ]);
        $query = Partner::query();

        if (request()->has('status')) {
            $query->where('status', request('status'));
        }

        if (request()->has(['search'])) {
            $searchVal = '%' . request('search') . '%';
            $query->where('name', 'LIKE', $searchVal);
        }



        if (request()->has(['field', 'direction'])) {
            $query->orderBy(request('field'), request('direction'));
        } else {
            $query->orderByDesc('id');
        }

        return Inertia::render(
            'Backend/Partner/Index',
            [
                'partners' => $query->paginate(),
                'filters' => request()->all(['search', 'field', 'direction', 'status']),
            ]
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'description' => 'nullable',
            'website_url' => 'nullable',
            'featured' => 'required|boolean',
            'status' => 'required',
            "logo" => "required|image|mimes:jpeg,png,jpg,gif,svg|max:2048",
        ]);

        try {
            $logo = null;
            if ($request->hasFile('logo')) {
                $logo = time() . '_' . $request->logo->getClientOriginalName();
                $request->logo->move(storage_path('partners'), $logo);
            }
            Partner::create([
                'name' => $request->name,
                'description' => $request->description,
                'website_url' => $request->website_url,
                'featured' => $request->featured,
                'status' => $request->status,
                'logo' => $logo,
            ]);
        } catch (Exception $e) {
            return redirect()->route('admin.partner')->with('error', 'Partner created failed.');
        }
        return redirect()->route('admin.partner')->with('success', 'Partner created.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required',
            'description' => 'nullable',
            'website_url' => 'nullable',
            'featured' => 'required|boolean',
            'status' => 'required',
            "logo" => "required",
        ]);

        try {
            $partner = Partner::find($id);

            $logo = $partner->logo;
            if ($request->logo instanceof UploadedFile) {
                $request->validate([
                    "logo" => "image|mimes:jpeg,png,jpg,gif,svg|max:2048",
                ]);
                $logo = time() . '_' . $request->logo->getClientOriginalName();
                $request->logo->move(storage_path('partners'), $logo);
            }

            $partner->update([
                'name' => $request->name,
                'description' => $request->description,
                'website_url' => $request->website_url,
                'featured' => $request->featured,
                'status' => $request->status,
                'logo' => $logo,
            ]);
        } catch (Exception $e) {
            return redirect()->route('admin.partner')->with('error', 'Partner updated failed.');
        }
        return redirect()->route('admin.partner')->with('success', 'Partner updated.');
    }

    public function destroy(Request $request, $id)
    {
        try {
            Partner::findOrFail($id)->delete();
        } catch (Exception $e) {
            return redirect()->route('admin.partner')->with('error', 'Partner deleted failed.');
        }
        return redirect()->route('admin.partner')->with('success', 'Partner deleted.');
    }
}
