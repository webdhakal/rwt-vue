<?php

namespace App\Http\Controllers\Backend;

use Inertia\Inertia;
use PHPUnit\Exception;
use App\Models\Counselor;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use App\Http\Controllers\Controller;


class CounselorController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'direction' => ['in:asc,desc'],
            'field' => ['in:name'],
            'status' => ['nullable', 'in:0,1'],
        ]);
        $query = Counselor::query();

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
            $query->orderBy('sort_order');
        }

        return Inertia::render(
            'Backend/Counselor/Index',
            [
                'team' => $query->paginate(),
                'filters' => request()->all(['search', 'field', 'direction', 'status']),
            ]
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'designation' => 'required',
            'status' => 'required',
            "image_url" => "required|image|mimes:jpeg,png,jpg,gif,svg|max:2048",
        ]);

        try {
            $image_url = null;
            if ($request->hasFile('image_url')) {
                $image_url = time() . '_' . $request->image_url->getClientOriginalName();
                $request->image_url->move(storage_path('counselors'), $image_url);
            }
            Counselor::create([
                'name' => $request->name,
                'designation' => $request->designation,
                'link' => $request->link ?? null,
                'sort_order' => $request->sort_order ?? 0,
                'status' => $request->status ?? 0,
                'image_url' => $image_url,
            ]);
        } catch (Exception $e) {
            return redirect()->route('admin.counselor')->with('error', 'Counselor created failed.');
        }
        return redirect()->route('admin.counselor')->with('success', 'Counselor created.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required',
            'designation' => 'required',
        ]);

        try {
            $testimonial = Counselor::find($id);

            $image_url = $testimonial->image_url;
            if ($request->image_url instanceof UploadedFile) {
                $request->validate([
                    "image_url" => "image|mimes:jpeg,png,jpg,gif,svg|max:2048",
                ]);
                $image_url = time() . '_' . $request->image_url->getClientOriginalName();
                $request->image_url->move(storage_path('counselors'), $image_url);
            }
            if ($request->image_url == null) {
                $image_url = null;
            }

            $testimonial->update([
                'name' => $request->name,
                'designation' => $request->designation,
                'link' => $request->link ?? null,
                'sort_order' => $request->sort_order ?? 0,
                'status' => $request->status ?? 0,
                'image_url' => $image_url,
            ]);
        } catch (Exception $e) {
            return redirect()->route('admin.counselor')->with('error', 'Counselor updated failed.');
        }
        return redirect()->route('admin.counselor')->with('success', 'Counselor updated.');
    }

    public function destroy(Request $request, $id)
    {
        try {
            Counselor::findOrFail($id)->delete();
        } catch (Exception $e) {
            return redirect()->route('admin.counselor')->with('error', 'Counselor deleted failed.');
        }
        return redirect()->route('admin.counselor')->with('success', 'Counselor deleted.');
    }
}
