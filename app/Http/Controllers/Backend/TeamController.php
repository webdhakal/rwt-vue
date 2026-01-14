<?php

namespace App\Http\Controllers\Backend;

use Inertia\Inertia;
use PHPUnit\Exception;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use App\Http\Controllers\Controller;


class TeamController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'direction' => ['in:asc,desc'],
            'field' => ['in:name'],
            'status' => ['nullable', 'in:0,1'],
        ]);
        $query = Team::query();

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
            'Backend/Team/Index',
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
                $request->image_url->move(storage_path('teams'), $image_url);
            }
            Team::create([
                'name' => $request->name,
                'designation' => $request->designation,
                'link' => $request->link ?? null,
                'sort_order' => $request->sort_order ?? 0,
                'status' => $request->status ?? 0,
                'image_url' => $image_url,
            ]);
        } catch (Exception $e) {
            return redirect()->route('admin.team')->with('error', 'Team created failed.');
        }
        return redirect()->route('admin.team')->with('success', 'Team created.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required',
            'designation' => 'required',
        ]);

        try {
            $testimonial = Team::find($id);

            $image_url = $testimonial->image_url;
            if ($request->image_url instanceof UploadedFile) {
                $request->validate([
                    "image_url" => "image|mimes:jpeg,png,jpg,gif,svg|max:2048",
                ]);
                $image_url = time() . '_' . $request->image_url->getClientOriginalName();
                $request->image_url->move(storage_path('teams'), $image_url);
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
            return redirect()->route('admin.team')->with('error', 'Team updated failed.');
        }
        return redirect()->route('admin.team')->with('success', 'Team updated.');
    }

    public function destroy(Request $request, $id)
    {
        try {
            Team::findOrFail($id)->delete();
        } catch (Exception $e) {
            return redirect()->route('admin.team')->with('error', 'Team deleted failed.');
        }
        return redirect()->route('admin.team')->with('success', 'Team deleted.');
    }
}
