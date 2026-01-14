<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\GenerateSlug;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Ecommerce\Entities\Category;
use Modules\Ecommerce\Entities\Product;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'direction' => ['in:asc,desc'],
            'field' => ['in:id,name,parent_id,slug,status'],
        ]);

        $query = Category::query()->with('children')->whereNull('parent_id');

        if (request()->has(['search'])) {
            $query->where('name', 'LIKE', '%' . request('search') . '%');
        }

        if (request()->has(['field', 'direction'])) {
            $query->orderBy(request('field'), request('direction'));
        } else {
            $query->orderByDesc('id');
        }

        $categories = $query->paginate(10)->withQueryString();

        return Inertia::render(
            'Admin/Categories/Index',
            [
                'categories' => $categories,
                'filters' => request()->all(['search', 'field', 'direction']),
            ]
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'parent_id' => 'nullable',
            'status' => 'required',
        ]);

        $data = [
            'name' => $request->name,
            'parent_id' => $request?->parent_id ?? 0,
            'status' =>  $request->status ?? 1,
            'image_url' => '',
            'slug' => GenerateSlug::createSlug(Category::class, 'slug', $request->name),
        ];
        if ($request->hasFile('image_url')) {
            $request->validate([
                'image_url' => 'image',
            ]);
            $image = $request->file('image_url');
            $image_name = time() . '.' . $image->getClientOriginalExtension();
            $image->storeAs('cat_images', $image_name);
            $data['image_url'] = $image_name;
        }

        Category::create($data);
        return redirect()->route('categories.index')->with('success', 'Category created successfully.');
    }

    public function destroy($category)
    {
        $category = Category::findOrFail($category);
        $category->update([
            'status' => 0,
        ]);
        return redirect()->route('categories.index')->with(['success', 'Category deleted successfully.']);
    }

    public function update(Request $request, $category)
    {
        $request->validate([
            'name' => 'required',
            'parent_id' => 'nullable',
        ]);


        $category  = Category::findOrFail($category);

        if ($request->hasFile('image_url')) {
            $request->validate([
                'image_url' => 'image',
            ]);
            $image = $request->file('image_url');
            $existing_logo = $category?->image_url;
            if ($existing_logo && file_exists(storage_path('cat_images/' . $existing_logo))) {
                unlink(storage_path('cat_images/' . $existing_logo));
            }
            $image_name = time() . '.' . $image->getClientOriginalExtension();
            $image->storeAs('cat_images', $image_name);
            $category->image_url = $image_name;
            $category->save();
        }

        Category::where('parent_id', $category->id)
            ->whereNotIn('name', $request->subCategory ?? [])
            ->delete();

        foreach ($request->subCategory ?? [] as $cat) {
            Category::where('parent_id', $category->id)->where('name', $cat)->updateOrCreate([
                'name' => $cat
            ], [
                'parent_id' => $category->id,
                'slug' => GenerateSlug::createSlug(Category::class, 'slug', $cat),
            ]);
        }
        Category::where('id', $category->id)->update([
            'name' => $request->name,
            'status' => $request->status,
            'slug' => GenerateSlug::createSlug(Category::class, 'slug', $request->name),
        ]);

        return to_route('categories.index')->with('success', 'Category Updated Successfully.');
    }

    public function assignProduct(Request $request)
    {
        $request->validate([
            'cat_id' => 'required',
        ]);

        $category = Category::find($request->cat_id);
        $category->products()->sync($request->product_ids);
        return redirect()->route('categories.index')->with('success', 'Product assigned successfully.');
    }
}
