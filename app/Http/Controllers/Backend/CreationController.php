<?php

namespace App\Http\Controllers\Backend;

use App\Models\Post;
use Inertia\Inertia;
use PHPUnit\Exception;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Creationcategory;
use Illuminate\Support\Facades\Auth;


class CreationController extends Controller
{
    public function index(Request $request, $type)
    {
        $request->merge(['type' => $type]);

        $request->validate([
            'direction' => ['in:asc,desc'],
            'field' => ['in:title'],
            'type' => ['in:Blog,Page,Test,Service,Course'],
        ]);
        $query = Post::query()->with('creationcategory')->where('type', $type);

        if (request()->has(['search'])) {
            $searchVal = '%' . request('search') . '%';
            $query->where('title', 'LIKE', $searchVal)
                ->orWhere('id', 'LIKE', $searchVal);
        }

        if (request()->has(['field', 'direction'])) {
            $query->orderBy(request('field'), request('direction'));
        } else {
            $query->orderByDesc('id');
        }
        return Inertia::render(
            'Backend/Creation/Index',
            [
                'posts' => $query->paginate()->through(function ($item) {
                    unset($item->descriptions);
                    return $item;
                }),
                'filters' => $request->all(['search', 'field', 'direction', 'type']),
            ]
        );
    }

    public function create(Request $request, $type)
    {
        $request->merge(['type' => $type]);
        $request->validate([
            'type' => ['in:Blog,Page,Test,Service,Course'],
        ]);

        // Get parent services for hierarchical structure
        $parentServices = [];
        if ($type === 'Service') {
            $parentServices = Post::where('type', 'Service')
                ->whereNull('parent_id')
                ->select('id', 'title')
                ->orderBy('title')
                ->get();
        }

        return Inertia::render(
            'Backend/Creation/Create',
            [
                'type' => $type,
                'categories' => fn() => Creationcategory::get(),
                'parentServices' => $parentServices,
            ]
        );
    }

    public function store(Request $request, $type)
    {

        $request->validate([
            "title" => "required",
            "slug" => "required|unique:posts",
            "status" => "required",
            'creationcategory_id' => 'nullable|exists:creationcategories,id',
            'parent_id' => 'nullable|exists:posts,id',
            "type" => "in:Blog,Page,Test,Service,Course",
            "featured_image" => "nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048",
            "cover_image" => "nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048",
            "meta_image" => "nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048",
        ]);

        try {
            DB::transaction(function () use ($request, $type) {
                // Handle featured image upload
                $featuredImage = null;
                if ($request->hasFile('featured_image')) {
                    $featuredImage = time() . '_' . $request->featured_image->getClientOriginalName();
                    $request->featured_image->move(storage_path('posts'), $featuredImage);
                }

                // Handle meta image upload
                $metaImage = null;
                if ($request->hasFile('meta_image')) {
                    $metaImage = time() . '_' . $request->meta_image->getClientOriginalName();
                    $request->meta_image->move(storage_path('posts'), $metaImage);
                }

                $coverImage = null;
                if ($request->hasFile('cover_image')) {
                    $coverImage = time() . '_' . $request->cover_image->getClientOriginalName();
                    $request->cover_image->move(storage_path('posts'), $coverImage);
                }

                Post::create([
                    'type' => $type,
                    'title' => $request->title,
                    'slug' => $request->slug,
                    'duration' => $request->duration,

                    'subtitle' => $request->subtitle,
                    'subdescription' => $request->subdescription,

                    'short_description' => $request->short_description,
                    'descriptions' => $request->descriptions,
                    'blocks' => $request->blocks,
                    'featured_image' => $featuredImage,
                    'featured_alt' => $request->featured_alt,
                    'cover_image' => $coverImage,
                    'cover_alt' => $request->cover_alt,
                    'author' => Auth::user(),
                    'sort_order' => $request->sort_order,
                    'status' => $request->status,
                    'creationcategory_id' => $request->creationcategory_id,
                    'parent_id' => $request->parent_id,

                    // SEO details
                    'meta_keywords' => $request->meta_keywords,
                    'meta_title' => $request->meta_title,
                    'meta_description' => $request->meta_description,
                    'meta_image' => $metaImage, // Added meta image

                    'canonical_url' => $request->canonical_url,
                    'structured_data' => $request->structured_data,
                    'meta_image' => $metaImage, // Added meta image
                    'meta_alt' => $request->meta_alt,
                ]);
            });
        } catch (Exception $e) {
            return redirect()->route('admin.creation', $type)->with('error', $type . ' creation failed.');
        }

        return redirect()->route('admin.creation', $type)->with('success', $type . ' created successfully.');
    }



    public function edit(Request $request, $type, $id)
    {
        $request->merge(['type' => $type]);
        $request->validate([
            'type' => ['in:Blog,Page,Test,Service,Course'],
        ]);

        $post = Post::where('type', $type)->findOrFail($id);

        if (!$post->blocks) {
            $post->blocks = $this->getContentArray($post->descriptions);
        }

        // Get parent services for hierarchical structure (excluding current post)
        $parentServices = [];
        if ($type === 'Service') {
            $parentServices = Post::where('type', 'Service')
                ->whereNull('parent_id')
                ->where('id', '!=', $id) // Exclude current post
                ->select('id', 'title')
                ->orderBy('title')
                ->get();
        }

        return Inertia::render(
            'Backend/Creation/Create',
            [
                'data' => $post,
                'type' => $type,
                'categories' => fn() => Creationcategory::get(),
                'parentServices' => $parentServices,
            ]
        );
    }


    public function update(Request $request, $type, $id)
    {
        $request->merge(['type' => $type]);
        $request->validate([
            "title" => "required",
            "slug" => "required|unique:posts,slug," . $id,
            "status" => "required",
            "type" => "in:Blog,Page,Test,Service,Course",
            'creationcategory_id' => 'nullable|exists:creationcategories,id',
            'parent_id' => 'nullable|exists:posts,id',
        ]);

        try {
            $post = Post::where('type', $type)->findOrFail($id);

            DB::transaction(function () use ($request, $post) {

                $featuredImage = $post->featured_image;
                if ($request->featured_image instanceof UploadedFile) {
                    $request->validate([
                        "featured_image" => "image|mimes:jpeg,png,jpg,gif,svg|max:2048",
                    ]);
                    $featuredImage = time() . '_' . $request->featured_image->getClientOriginalName();
                    $request->featured_image->move(storage_path('posts'), $featuredImage);
                }
                if ($request->featured_image == null) {
                    $featuredImage = null;
                }

                $coverImage = $post->cover_image;
                if ($request->cover_image instanceof UploadedFile) {
                    $request->validate([
                        "cover_image" => "image|mimes:jpeg,png,jpg,gif,svg|max:2048",
                    ]);
                    $coverImage = time() . '_' . $request->cover_image->getClientOriginalName();
                    $request->cover_image->move(storage_path('posts'), $coverImage);
                }
                if ($request->cover_image == null) {
                    $coverImage = null;
                }

                $metaImage = $post->meta_image;
                if ($request->meta_image instanceof UploadedFile) {
                    $request->validate([
                        "meta_image" => "image|mimes:jpeg,png,jpg,gif,svg|max:2048",
                    ]);
                    $metaImage = time() . '_' . $request->meta_image->getClientOriginalName();
                    $request->meta_image->move(storage_path('posts'), $metaImage);
                }
                if ($request->meta_image == null) {
                    $metaImage = null;
                }

                $payload = [
                    'title' => $request->title,
                    'slug' => $request->slug,
                    'duration' => $request->duration,

                    'subtitle' => $request->subtitle,
                    'subdescription' => $request->subdescription,

                    'short_description' => $request->short_description,
                    'descriptions' => $request->descriptions,
                    'blocks' => $request->blocks,
                    'featured_image' => $featuredImage,
                    'featured_alt' => $request->featured_alt,
                    'cover_image' => $coverImage,
                    'cover_alt' => $request->cover_alt,
                    'author' => $request->author,
                    'sort_order' => $request->sort_order,
                    'status' => $request->status,
                    'creationcategory_id' => $request->creationcategory_id,
                    'parent_id' => $request->parent_id,

                    // SEO details
                    'meta_keywords' => $request->meta_keywords,
                    'meta_title' => $request->meta_title,
                    'meta_description' => $request->meta_description,
                    'canonical_url' => $request->canonical_url,
                    'structured_data' => $request->structured_data,
                    'meta_image' => $metaImage, // Added meta image
                    'meta_alt' => $request->meta_alt,
                ];

                $post->update($payload);
            });
        } catch (Exception $e) {
            return redirect()->back()->with('error', $type . ' updated failed.');
        }
        return redirect()->back()->with('success', $type . ' updated successfully.');
    }

    public function destroy(Request $request, $type, $id)
    {
        $request->merge(['type' => $type]);
        $creation = Post::where('type', $type)->findOrFail($id);
        $creation->delete();
        return redirect()->route('admin.creation', $type)->with('success', "$type deleted successfully.");
    }

    //comments
    public function comments(Request $request, $id = null)
    {
        $request->validate([
            'direction' => ['in:asc,desc'],
            'field' => ['in:created_at'],
            'status' => ['nullable', 'in:0,1'],
        ]);
        // if no satatus
        if (!$request->has('status')) {
            $request->merge(['status' => 1]);
        }

        $query = Comment::query()->with(['commentable' => function ($q) {
            $q->select('id', 'title', 'slug', 'type');
        }])->where('commentable_type', Post::class);

        if ($id) {
            $query->where('commentable_id', $id);
        }

        if (request()->has('status')) {
            $query->where('status', request('status'));
        }

        if (request()->has(['search'])) {
            $searchVal = '%' . request('search') . '%';
            $query->where('name', 'LIKE', $searchVal)
                ->orWhere('comment', 'LIKE', $searchVal)
                ->orWhere('email', 'LIKE', $searchVal);
        }

        if (request()->has(['field', 'direction'])) {
            $query->orderBy(request('field'), request('direction'));
        } else {
            $query->orderByDesc('id');
        }

        return Inertia::render(
            'Backend/Comments/Index',
            [
                'comments' => $query->paginate(),
                'filters' => request()->all(['search', 'field', 'direction', 'status']),
            ]
        );
    }

    public function commentStatusToggle(Request $request, $id)
    {
        $comment = Comment::findOrFail($id);
        $comment->update(['status' => !$comment->status]);
        return redirect()->back()->with('success', 'Comment updated.');
    }

    private function getContentArray($content)
    {
        $pattern = '/<(h[1-3])>(.*?)<\/\1>/i';

        // Split content using the titles as delimiters while keeping the titles
        preg_match_all($pattern, $content, $matches, PREG_OFFSET_CAPTURE);

        $result = [];
        $lastPos = 0;
        $prevTitle = null;

        if (count($matches[0]) == 0) {
            return [['tab_title' => '', 'title' => '', 'content' => $content]];
        }

        foreach ($matches[0] as $index => $match) {
            $titleTag = $match[0];
            $titleText = strip_tags($titleTag); // Extract plain text title
            $pos = $match[1];

            // Extract content between titles
            $contentPart = substr($content, $lastPos, $pos - $lastPos);
            $contentPart = trim($contentPart);

            if ($prevTitle !== null) {
                $result[] = ['tab_title' => $prevTitle, 'title' => $prevTitle, 'content' => $contentPart];
            }

            $prevTitle = $titleText;
            $lastPos = $pos + strlen($titleTag);
        }

        // Add last section
        $remainingContent = trim(substr($content, $lastPos));
        if ($prevTitle !== null) {
            $result[] = ['tab_title' => $prevTitle, 'title' => $prevTitle, 'content' => $remainingContent];
        }

        return $result;
    }
}
