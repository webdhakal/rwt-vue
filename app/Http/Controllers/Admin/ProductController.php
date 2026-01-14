<?php

namespace App\Http\Controllers\Admin;

use App\Models\Option;
use Exception;
use Inertia\Inertia;
use App\Models\Attribute;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Helpers\GenerateSlug;
use App\Models\ProductCategory;
use Illuminate\Http\UploadedFile;
use App\Models\StockUpdateHistory;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Modules\Ecommerce\Entities\Product;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'direction' => ['in:asc,desc'],
            'field' => ['in:name,sell_price,status,created_at'],
        ]);

        $query = Product::query()->with('categories', 'variants');

        if (request()->has(['search'])) {
            $query->where('name', 'LIKE', '%' . request('search') . '%')
                ->orWhere('sku', 'LIKE', '%' . request('search') . '%');
        }

        if (request()->has(['field', 'direction'])) {
            $query->orderBy(request('field'), request('direction'));
        } else {
            $query->orderByDesc('id');
        }

        $products = $query->paginate(10)->through(function ($product) {
            return [
                'id'          => $product->id,
                'name'        => $product->name,
                'sku'         => $product->sku,
                'slug'        => $product->slug,
                'amount'      => $product->sell_price,
                'price_range' => $product->price_range,
                'has_variant' => $product->has_variant,
                'variations'  => $product->variants,
                'image'       => '',
                'categories'  => $product->categories->pluck('name'),
                'status'      => ($product->status == 0) ? 'Inactive' : 'Active',
                'created_at'  => $product->created_at,
            ];
        })->withQueryString();

        return Inertia::render('Admin/Products/Index', [
            'products' => $products,
            'filters' => request()->all(['search', 'field', 'direction']),

        ]);
    }

    public function create()
    {

        return Inertia::render('Admin/Products/Create', [
            'categories' => ProductCategory::with('child')
                ->select(['id', 'name', 'status'])
                ->where(['status' => 1, 'parent_id' => 0])
                ->get(),
            'default_attributes' => Attribute::with('attribute_values')->where('active', 1)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'product_name' => 'required',
            'sku' => 'nullable|unique:products,sku|string|min:3',
            'slug' => 'nullable|unique:products,slug',
            // limit to max char to 500
            'short_description' => 'nullable|max:400',
            'product_description' => 'nullable',
            'images' => 'required',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,svg|max:5120',
            'attributes.*.values' => 'required_if:attributes.*.isChecked,true',

            'sell_price' => 'required_without:product_variations|numeric|min:0',
            'previous_price' => 'nullable|numeric',
            'unit_weight' => 'nullable|numeric|min:0',
            'cost_per_item' => 'nullable|numeric',
            'stock' => 'required_without:product_variations|numeric|min:0',

            'product_variations.*.sell_price' => 'required|gte:0',
            'product_variations.*.previous_price' => 'nullable|gte:0',
            'product_variations.*.cost_per_item' => 'nullable| gte:0',
            'product_variations.*.stock' => 'required| numeric| min:0',
        ]);

        try {
            // Product Management
            DB::transaction(function () use ($request) {
                $product = Product::create([
                    'name' => $request->product_name,
                    'sku' => $request->sku ?? null,
                    'slug' => $request->slug ??
                        GenerateSlug::createSlug(
                            Product::class,
                            'slug',
                            $request->product_name
                        ),
                    'short_description' => strip_tags(
                        $request->short_description,
                        '<p><a><b><i><strong><em><ul><ol><li><br><h1><h2><h3><h4><h5><h6><blockquote><table><tr><td><th><tbody><thead><tfoot><span><div><img>'
                    ),
                    'description' => strip_tags(
                        $request->product_description,
                        '<p><a><b><i><strong><em><ul><ol><li><br><h1><h2><h3><h4><h5><h6><blockquote><table><tr><td><th><tbody><thead><tfoot><span><div><img>'
                    ),

                    'cost_per_item' => $request->cost_per_item,
                    'unit_weight' => $request->unit_weight,
                    'previous_price' => $request->previous_price,
                    'sell_price' => $request->sell_price,

                    'stock' => $request->stock ?? 0,
                    'backorder' => boolval(
                        $request->backorder
                    ),

                    'has_variant' => count($request->product_variations ?? []),
                    'attributes' => $request->input('attributes'),

                    // 'status' => boolval($request->status),
                    'is_visible' => boolval($request->is_visible),
                ]);

                // Parent Images Management
                $uploadedImageRefs = [];
                if (count($request->images ?? [])) {

                    $storage_location = 'products/';

                    foreach ($request->images as $image) {

                        $filename = explode('.', $image->getClientOriginalName())[0];
                        $imageName = $filename . '_' . time() . '.' . $image->extension();

                        $image->storeAs($storage_location, $imageName);

                        // Saving image in database
                        $newImage = $product->images()->create([
                            'name' => $imageName,
                            'path' => $storage_location,
                        ]);

                        // uploaded image sharing
                        $uploadedImageRefs[$filename] = $newImage;
                    }
                }

                if ($request->has('featured_image') && ($request->featured_image instanceof UploadedFile)) {
                    $featuredFilename = explode('.', ($request->featured_image)->getClientOriginalName())[0];
                    $featuredTaggedImage = $uploadedImageRefs[$featuredFilename] ?? null;

                    if ($featuredTaggedImage) {
                        $product->featured_image = $featuredTaggedImage['name'] ?? null;
                        $product->save();
                    }
                }

                // Product variation management
                if (count($request->product_variations ?? [])) {
                    foreach ($request->product_variations as $variation) {
                        $createdVariation = $product
                            ->product_variations()
                            ->create([

                                'name' => $variation['name'],
                                'sku' => $variation['sku'] ?? null,

                                'cost_per_item' => $variation['cost_per_item'],
                                'previous_price' => $variation['previous_price'],
                                'sell_price' => $variation['sell_price'],

                                'stock' => $variation['stock'] ?? 0,
                                'backorder' => boolval(
                                    $variation['backorder']
                                ),

                                'attributes' => $variation['attributes'],
                                'status' => boolval(
                                    $variation['status']
                                ),
                            ]);

                        if ($variation['image'] ?? null) {
                            $variationFilename = explode('.', ($variation['image'])->getClientOriginalName())[0];
                            $taggedImage = $uploadedImageRefs[$variationFilename] ?? null;

                            if ($taggedImage) {
                                $imageData = [
                                    'name' => $taggedImage['name'] ?? null,
                                    'path' => $taggedImage['path'] ?? null,
                                ];
                            }

                            $createdVariation->image()->create($imageData);
                        }

                        //Update stock history
                        StockUpdateHistory::create([
                            'product_id' => $createdVariation->id,
                            'adjust_type' => 'purchase',
                            'adjust_quantity' => $createdVariation->stock,
                            'user_id' => auth()->user()->id ?? null,
                            'remarks' => 'Initial'
                        ]);
                    }
                } else {
                    //Update stock history
                    StockUpdateHistory::create([
                        'product_id' => $product->id,
                        'adjust_type' => 'purchase',
                        'adjust_quantity' => $product->stock,
                        'user_id' => auth()->user()->id ?? null,
                        'remarks' => 'Initial'
                    ]);
                }

                // Product Category Management
                $product->categories()->sync($request->categories);
            });
            return to_route('product')->with('success', 'Product Created Successfully.');
        } catch (Exception $e) {
            // Log::error("product_store", ['trace' => $e->getTraceAsString()]);
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function edit($id)
    {
        return Inertia::render('Admin/Products/Edit', [
            'categories' => ProductCategory::with('child')->select(['id', 'name', 'status'])
                ->where(['status' => 1, 'parent_id' => 0])->get(),

            'product' => Product::where('id', $id)
                ->with(['images', 'categories', 'product_variations.image'])->first(),
        ]);
    }


    public function update(Request $request, $id)
    {
        $request->validate([
            'product_name' => 'required',
            'sku' => 'nullable|unique:products,sku,' . $id . ',id|string|min:3',
            'slug' => 'required|unique:products,slug,' . $id . ',id',
            'short_description' => 'nullable|max:400',
            'product_description' => 'nullable',
            'images' => 'required',
            'attributes.*.values' => 'required_if:attributes.*.isChecked,true',

            'sell_price' => 'required_without:product_variations|numeric|min:0',
            'unit_weight' => 'nullable|numeric|min:0',
            'previous_price' => 'nullable|numeric',
            'cost_per_item' => 'nullable|numeric',

            'product_variations.*.sell_price' => 'required|gte:0',
            'product_variations.*.previous_price' => 'nullable|numeric',
            'product_variations.*.cost_per_item' => 'nullable|numeric',
            'product_variations.*.stock' => 'nullable| numeric',
        ]);

        try {
            $product = Product::findOrFail($id);

            DB::transaction(function () use ($request, $product) {

                $product->update(
                    [
                        'name' => $request->product_name,
                        'sku' => $request->sku ?? null,
                        'short_description' => strip_tags(
                            $request->short_description,
                            '<p><a><b><i><strong><em><ul><ol><li><br><h1><h2><h3><h4><h5><h6><blockquote><table><tr><td><th><tbody><thead><tfoot><span><div><img>'
                        ),
                        'description' => strip_tags(
                            $request->product_description,
                            '<p><a><b><i><strong><em><ul><ol><li><br><h1><h2><h3><h4><h5><h6><blockquote><table><tr><td><th><tbody><thead><tfoot><span><div><img>'
                        ),
                        'slug' => $request->slug,

                        'cost_per_item' => $request->cost_per_item,
                        'previous_price' => $request->previous_price,
                        'sell_price' => $request->sell_price,
                        'unit_weight' => $request->unit_weight,
                        'has_variant' => count($request->product_variations ?? []),
                        'attributes' => $request->input('attributes'),

                        'status' => boolval($request->status),
                        'is_visible' => boolval($request->is_visible),
                    ]
                );

                // Parent Images Management
                $uploadedImageRefs = [];
                if (count($request->images ?? [])) {

                    $storage_location = 'products/';

                    $existing_image_ids = []; // collecting existing ids
                    foreach ($request->images as $image) {
                        if (is_array($image)) {
                            $existing_image_ids[] = $image['id'];
                        } else {

                            // check if the image is valid
                            if (!($image instanceof UploadedFile)) {
                                continue;
                            }
                            // check the mimes:jpeg,png,jpg,gif,svg and size max:5120 make validator and continue if fails
                            $validator = Validator::make(
                                ['image' => $image],
                                ['image' => 'image|mimes:jpeg,png,jpg,gif,svg|max:5120']
                            );
                            if ($validator->fails()) {
                                continue;
                            }


                            // Saving image in storage
                            $filename = explode('.', $image->getClientOriginalName())[0];
                            $imageName = $filename . '_' . time() . '.' . $image->extension();

                            $image->storeAs($storage_location, $imageName);

                            // Saving image in database
                            $newImage = $product->images()->create([
                                'name' => $imageName,
                                'path' => $storage_location,
                            ]);
                            $existing_image_ids[] = $newImage['id'];

                            // uploaded image sharing
                            $uploadedImageRefs[$filename] = $newImage;
                        }
                    }
                    // Removing non existing images records if some
                    $residualImages = $product->images()->whereNotIn('id', $existing_image_ids);
                    foreach ($residualImages->get() as $residualImage) {

                        // delete the file
                        Storage::delete("{$residualImage->path}{$residualImage->name}");
                    }
                    $residualImages->delete();
                }

                // Featured Image Management
                if ($request->has('featured_image')) {

                    $featuredImageItm = $request->featured_image;
                    if ($featuredImageItm instanceof UploadedFile) {
                        $featuredFilename = explode('.', $featuredImageItm->getClientOriginalName())[0];
                        $featuredTaggedImage = $uploadedImageRefs[$featuredFilename] ?? null;

                        if ($featuredTaggedImage) {
                            $product->featured_image = $featuredTaggedImage['name'] ?? null;
                            $product->save();
                        }
                    }

                    if (is_array($featuredImageItm) && isset($featuredImageItm['name'], $featuredImageItm['path'])) {
                        if (!Storage::exists("{$featuredImageItm['path']}/{$featuredImageItm['name']}") || $featuredImageItm == null) {
                            $product->featured_image = null;
                        } else {
                            $product->featured_image = $featuredImageItm['name'];
                        }
                        $product->save();
                    }
                }


                // Product variation management
                $existing_variation_ids = []; //collecting variations existing ids
                if (count($request->product_variations ?? [])) {
                    foreach ($request->product_variations as $variation) {

                        $variationDetails = [
                            'name' => $variation['name'],
                            'sku' => $variation['sku'] ?? null,

                            'cost_per_item' => $variation['cost_per_item'],
                            'previous_price' => $variation['previous_price'],
                            'sell_price' => $variation['sell_price'],
                            'attributes' => $variation['attributes'],
                            'status' => boolval(
                                $variation['status']
                            ),
                        ];

                        if (!isset($variation['id'])) {
                            $variationDetails['stock'] = $variation['stock'] ?? 0;
                        }


                        // Variation Tagged Images
                        $retVariation = $product->product_variations()->updateOrCreate(
                            ['id' => $variation['id'] ?? null,],
                            $variationDetails
                        );
                        $variationProduct = Product::findOrFail($variation['id'] ?? $retVariation->id);

                        if (!$variationProduct) {
                            // setting newly created variation
                            $variationProduct = $retVariation;
                        }

                        $imageData = null;

                        if (is_array($variation['image'] ?? null) && Storage::exists("{$variation['image']['path']}/{$variation['image']['name']}")) {
                            $imageData = [
                                'name' => $variation['image']['name'] ?? null,
                                'path' => $variation['image']['path'] ?? null,
                            ];
                        }

                        if (($variation['image'] ?? null) instanceof UploadedFile) {
                            $variationFilename = explode('.', $variation['image']->getClientOriginalName())[0];
                            $taggedImage = $uploadedImageRefs[$variationFilename] ?? null;

                            if ($taggedImage) {
                                $imageData = [
                                    'name' => $taggedImage['name'] ?? null,
                                    'path' => $taggedImage['path'] ?? null,
                                ];
                            }
                        }

                        $variationProduct->images()->delete();
                        if ($imageData && isset($imageData['name'], $imageData['path'])) {
                            $variationProduct->image()->create($imageData);
                        }

                        // Collecting created/updated ids
                        $existing_variation_ids[] = $retVariation->id;
                    }
                }
                // Removing unused variations
                $product->product_variations()->whereNotIn('id', $existing_variation_ids)->delete();

                // Product Category Management
                $product->categories()->sync($request->categories);
            });
            return redirect()->back()->with('success', 'Product Updated Successfully.');
        } catch (Exception $e) {
            \Log::error("product_update", ['trace' => $e->getTraceAsString()]);
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function show(string $id)
    {
        $product = Product::with(['categories:name', 'product_variations', 'images', 'image'])
            ->where(['id' => $id, 'parent_id' => null])->first();
        if (!$product) {
            abort(404);
        }

        return Inertia::render('Admin/Products/Details', [
            'product' => $product,
        ]);
    }

    public function stockIndex(Request $request)
    {
        $query = Product::query();
        if (request()->has(['search'])) {

            $query->where(function ($query) {
                $query->where('products.name', 'LIKE', '%' . request('search') . '%')
                    ->orWhere('products.id', 'LIKE', '%' . request('search') . '%')
                    ->orWhere('products.sku', 'LIKE', '%' . request('search') . '%');
            });
        }

        $products = $query->with(['product_variations', 'image'])
            ->select(
                'products.*',
                DB::raw('(CASE has_variant WHEN 0 THEN stock ELSE (SELECT SUM(stock) FROM products as p where p.parent_id=products.id AND p.deleted_at IS NULL) END) as calc_stock')
            )
            ->whereNull('parent_id')
            ->where('status', 1)
            ->orderBy('calc_stock')
            ->paginate(10)->withQueryString();

        return Inertia::render('Admin/Products/stockIndex', [
            'products' => $products,
            'filters' => request()->all(['search', 'field', 'direction']),
        ]);
    }

    public function stockHistory(Request $request, $id)
    {
        $product = Product::with(['product_variations', 'parent.image', 'image'])->findOrfail($id);
        $ids = Product::where('parent_id', $id)->orWhere('id', $id)->pluck('id');
        $stockHistory = StockUpdateHistory::whereIn('product_id', $ids)
            ->with(['user:id,name', 'product:id,name'])
            ->orderBy('id')->paginate();
        return Inertia::render('Admin/Products/stockHistory', [
            'product' => $product,
            'stockHistory' => $stockHistory,
        ]);
    }

    public function updateStock(Request $request)
    {
        $request->validate([
            'acquired_stocks' => 'required|array',
            'acquired_stocks.*.product_id' => 'required|exists:products,id',
            'acquired_stocks.*.new_stock' => 'required|numeric|min:0',
            'acquired_stocks.*.stockType' => 'required|in:external_sale,purchase,damage,lost',
        ]);
        try {
            foreach ($request->acquired_stocks as $stock) {
                $product = Product::find($stock['product_id']);



                if ($product) {
                    $isAddStock = ($stock['stockType'] == 'purchase');
                    $product->update([
                        'stock' => $isAddStock ? ($product->stock + $stock['new_stock'])
                            : ($product->stock - $stock['new_stock']),
                        'status' => $stock['status'],
                        'backorder' => $stock['backorder']
                    ]);

                    // create stock history here
                    if ($stock['new_stock'] != 0) {
                        StockUpdateHistory::create([
                            'product_id' => $stock['product_id'],
                            'adjust_type' => $stock['stockType'],
                            'adjust_quantity' => $stock['new_stock'],
                            'user_id' => auth()->user()->id ?? null,
                        ]);
                    }
                }
            }

            return to_route('stocks')->with('success', 'Stock Added Successfully.');
        } catch (Exception $e) {
            return to_route('stocks')->with('error', $e->getMessage());
        }
    }

    public function bulk_import(Request $request)
    {
        if ($request->download_template) {
            $path = resource_path('files/orderflow_bulk_product_import_template.xlsx');
            return response()->download($path, 'orderflow_bulk_product_import_template-' . now() . '.xlsx');
        }

        $products = [];

        return Inertia::render('Admin/Products/ImportBulkProduct', [
            'validated_products' => $products,
            'returned' => false,
        ]);
    }

    public function storeBulkImport(Request $request)
    {

        if ($request->has('file')) {
            $request->validate([
                'file' => 'nullable|file|mimes:xlsx,xls',
            ]);

            $file = $request->file('file');

            // read xlsx file
            $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
            $spreadsheet = $reader->load($file);
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = array_slice($worksheet->toArray(null, true, false, false), 3);

            $products = [];
            foreach ($rows as $row) {

                $attributes = [];
                if ($row[9] == 1) {
                    // if has variant


                    if ($row[10]) {
                        // Attribute1 handling
                        $values = array_filter(explode(',', $row[11]));
                        $attributes[] = [
                            'name' => $row[10],
                            'values' => array_map(function ($item) {
                                return ucfirst(Str::camel($item));
                            }, $values),
                            'isChecked' => $values ? true : false
                        ];
                    }

                    if ($row[12]) {
                        // Attribute2 handling
                        $values = array_filter(explode(',', $row[13]));
                        $attributes[] = [
                            'name' => $row[12],
                            'values' => array_map(function ($item) {
                                return ucfirst(Str::camel($item));
                            }, $values),
                            'isChecked' => $values ? true : false
                        ];
                    }

                    if ($row[14]) {
                        // Attribute3 handling
                        $values = array_filter(explode(',', $row[15]));
                        $attributes[] = [
                            'name' => $row[14],
                            'values' => array_map(function ($item) {
                                return ucfirst(Str::camel($item));
                            }, $values),
                            'isChecked' => $values ? true : false
                        ];
                    }
                }

                if (!$row[4]) {
                    continue;
                }

                $products[] = [
                    'sku' => $row[2],
                    'name' => $row[3],
                    'sell_price' => $row[4],
                    'stock' => $row[5],
                    'unit_weight' => $row[6],
                    'description' => $row[7],
                    'backorder' => $row[8],
                    'has_variant' => $row[9],
                    'attributes' => $attributes ?? [],

                    'images' => [],
                    'cost_per_item' => "",
                    'previous_price' => "",
                    'parent_id' => null,
                    'status' => true,
                ];
            }

            return Inertia::render('Admin/Products/ImportBulkProduct', [
                'validated_products' => $products,
                'returned' => false,
            ]);
        }


        if ($request->has('products')) {
            $failedProducts = [];
            $errors = [];
            foreach ($request->products as $product) {
                try {
                    DB::transaction(function () use ($product, &$failedProducts, &$errors) {
                        $validator = validator($product, [
                            'sku' => 'nullable|unique:products,sku',
                            'name' => 'required|min:3',
                            'slug' => 'nullable|unique:products,slug',
                            'images.*' => 'image|mimes:jpeg,png,jpg,gif,svg|max:5120',

                            'sell_price' => 'required_without:product_variations|numeric|min:0',
                            'previous_price' => 'nullable|numeric',
                            'unit_weight' => 'nullable|numeric|min:0',
                            'cost_per_item' => 'nullable|numeric',
                            'stock' => 'required_without:product_variations|numeric|min:0',

                            'product_variations.*.sell_price' => 'required|gte:0',
                            'product_variations.*.stock' => 'required| numeric| min:0',
                        ]);

                        if ($validator->fails()) {
                            $errors[] = $validator->errors()->all();
                            $failedProducts[] = $product;
                        } else {
                            $parentProduct = Product::create([
                                'name' => $product['name'],
                                'sku' => $product['sku'] ?? null,
                                'slug' => GenerateSlug::createSlug(
                                    Product::class,
                                    'slug',
                                    $product['name']
                                ),
                                'description' => $product['description'],

                                'cost_per_item' => $product['cost_per_item'],
                                'unit_weight' => $product['unit_weight'],
                                'previous_price' => $product['previous_price'],
                                'sell_price' => $product['sell_price'],

                                'stock' => $product['stock'] ?? 0,
                                'backorder' => boolval(
                                    $product['backorder']
                                ),

                                'has_variant' => $product['has_variant'],
                                'attributes' => $product['attributes'] ?? [],

                                'status' => boolval($product['status']),
                            ]);

                            // Images Management
                            if (count($product['images'] ?? [])) {
                                $storage_location = 'products/';
                                foreach ($product['images'] as $image) {
                                    // Saving image in storage
                                    $filename = explode('.', $image->getClientOriginalName())[0];
                                    $imageName = $filename . '_' . time() . '.' . $image->extension();

                                    $image->storeAs($storage_location, $imageName);

                                    // Saving image in database
                                    $parentProduct->images()->create([
                                        'name' => $imageName,
                                        'path' => $storage_location,
                                    ]);
                                }
                            }

                            // store variants
                            if ($product['has_variant'] != 0) {
                                foreach ($product['variants'] as $variation) {
                                    $createdVariation = $parentProduct
                                        ->product_variations()
                                        ->create([
                                            'name' => $variation['name'],
                                            'sku' => $variation['sku'] ?? null,

                                            'cost_per_item' => $variation['cost_per_item'],
                                            'previous_price' => $variation['previous_price'],
                                            'sell_price' => $variation['sell_price'],

                                            'stock' => $variation['stock'] ?? 0,
                                            'backorder' => boolval(
                                                $variation['backorder']
                                            ),

                                            'attributes' => $variation['attributes'] ?? "",
                                            'status' => boolval(
                                                $variation['status']
                                            ),
                                        ]);

                                    //Update stock history
                                    StockUpdateHistory::create([
                                        'product_id' => $createdVariation->id,
                                        'adjust_type' => 'purchase',
                                        'adjust_quantity' => $createdVariation->stock,
                                        'user_id' => auth()->user()->id ?? null,
                                        'remarks' => 'Initial'
                                    ]);
                                }
                            } else {
                                //Update stock history
                                StockUpdateHistory::create([
                                    'product_id' => $parentProduct->id,
                                    'adjust_type' => 'purchase',
                                    'adjust_quantity' => $parentProduct->stock,
                                    'user_id' => auth()->user()->id ?? null,
                                    'remarks' => 'Initial'
                                ]);
                            }
                        }
                    });
                } catch (Exception $e) {
                    $errors[] = $e->getMessage();
                    $failedProducts[] = $product;
                }
            }

            // return back with failed products
            return Inertia::render('Admin/Products/ImportBulkProduct', [
                'validated_products' => $failedProducts,
                'errors' => $errors,
                'returned' => true,
            ]);
        }
    }


    public function labels_print(Request $request)
    {

        $request->validate([
            'items' => 'required|array',
            'items.*' => 'exists:products,id',
            'stocks' => 'required|array',
            'stocks.*' => 'numeric|min:0',
        ]);

        $printData = [];

        $products = Product::with(['parent'])
            ->where('status', 1)
            ->whereIn('id', $request->items)->get();

        foreach ($products as $key => $product) {
            $product->stock = $request->stocks[$key];
            $printData[] = [
                'copies' => $request->stocks[$key],
                'variant' => $product->name,
                'name' => $product->parent ? $product->parent->name : '',
                'sku' => $product->sku ?? 'OFW-' . $product->id,
                'amount' => $product->sell_price,
            ];
        }


        return view('print.product_label', [
            'currency' => Option::where('key', 'currency')->first()->value ?? "Rs.",
            'items' => $printData,
        ]);
    }

    public function getProductDetails(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:products,id',
        ]);
        $product = Product::with(['product_variations:id,parent_id,name,stock'], ['image'])
            ->whereNull('parent_id')
            ->where('status', 1)
            ->where('id', $request->id)->first();
        if (!$product) {
            return response()->json(['error' => 'Product not found'], 404);
        }

        return response()->json($product);
    }

    public function getProductList(Request $request)
    {
        $products = Product::select([
            'id',
            'name',
            'sku',
            'parent_id',
            'sell_price',
            'has_variant',
            'stock',
            'backorder'
        ])
            ->with([
                'product_variations:id,name,parent_id,sell_price,has_variant,stock,backorder',
                'image:id,name,path,imageable_id'
            ])
            ->where([
                'status' => 1,
                'parent_id' => null
            ])
            ->where('name', 'LIKE', '%' . $request->search . '%')->limit(10)->get();
        return response()->json($products);
    }
}
