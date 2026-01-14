<?php

namespace App\Http\Controllers\Backend;

use Inertia\Inertia;
use App\Models\Event;
use PHPUnit\Exception;
use App\Models\Sponsor;
use App\Models\Category;
use App\Models\EventJury;
use App\Models\Destination;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;

class DestinationController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'direction' => ['in:asc,desc'],
            'field' => ['in:created_at,name,id'],
        ]);
        $query = Destination::query();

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
            'Backend/Destination/Index',
            [
                'destinations' => $query->paginate(10),
                'filters' => request()->all(['search', 'field', 'direction']),
            ]
        );
    }

    public function create(Request $request)
    {
        return Inertia::render(
            'Backend/Destination/Create'
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            "name" => "required",
            "slug" => "required|unique:destinations",
            "status" => "required|boolean",
            "featured_image" => "nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048",
            "cover_image" => "nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048",
            "meta_image" => "nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048",
        ]);

        try {
            DB::transaction(function () use ($request) {
                // Handle featured image upload
                $featuredImage = null;
                if ($request->hasFile('featured_image')) {
                    $featuredImage = time() . '_' . $request->featured_image->getClientOriginalName();
                    $request->featured_image->move(storage_path('destinations'), $featuredImage);
                }

                $coverImage = null;
                if ($request->hasFile('cover_image')) {
                    $coverImage = time() . '_' . $request->cover_image->getClientOriginalName();
                    $request->cover_image->move(storage_path('destinations'), $coverImage);
                }

                // Handle meta image upload
                $metaImage = null;
                if ($request->hasFile('meta_image')) {
                    $metaImage = time() . '_' . $request->meta_image->getClientOriginalName();
                    $request->meta_image->move(storage_path('destinations'), $metaImage);
                }

                Destination::create([
                    'name' => $request->name,
                    'slug' => $request->slug,
                    'duration' => $request->duration,

                    'subtitle' => $request->subtitle,
                    'subdescription' => $request->subdescription,

                    'short_description' => $request->short_description,
                    'description' => $request->description,
                    'blocks' => $request->blocks,
                    'featured_image' => $featuredImage,
                    'featured_alt' => $request->featured_alt,
                    'cover_image' => $coverImage,
                    'cover_alt' => $request->cover_alt,
                    'sortorder' => $request->sortorder ?? 0,
                    'status' => $request->status,
                    'meta_title' => $request->meta_title,
                    'meta_description' => $request->meta_description,
                    'meta_keywords' => $request->meta_keywords,
                    'meta_image' => $metaImage,
                    'meta_alt' => $request->meta_alt,
                    'canonical_url' => $request->canonical_url,
                    'structured_data' => $request->structured_data,
                    'attributes' => $request->attributes ? json_encode($request->attributes) : null,
                ]);
            });
        } catch (Exception $e) {
            return redirect()->route('admin.destination')->with('error', 'Destination creation failed.');
        }

        return redirect()->route('admin.destination')->with('success', 'Destination created successfully.');
    }

    public function edit(Request $request, $id)
    {
        $destination = Destination::findOrFail($id);
        if (!$destination->blocks) {
            $destination->blocks = $this->getContentArray($destination->description);
        }
        return Inertia::render(
            'Backend/Destination/Create',
            [
                'destination' => $destination,
            ]
        );
    }


    public function details(Request $request, $id)
    {
        $categories = Category::where('status', 1)->get();
        $sponsors = Sponsor::where('status', 1)->get();

        $event = Event::with(['eventcategories', 'eventgalleries', 'eventjuries', 'eventparticipants', 'eventsponsors'])
            ->where('type', 'festival')->findOrFail($id);

        return Inertia::render(
            'Backend/Event/Details',
            [
                'event' => $event,
                'categories' => $categories,
                'sponsors' => $sponsors,
                'create_type' => $event->type
            ]
        );
    }

    public function view(Request $request, $id)
    {
        $destination = Destination::findOrFail($id);
        return Inertia::render(
            'Backend/Destination/Details',
            [
                'event' => $destination,
                'create_type' => 'normal',
            ]
        );
    }



    public function update(Request $request, $id)
    {
        $request->validate([
            "name" => "required",
            "slug" => "required|unique:destinations,slug,$id",
            "status" => "required|boolean",
        ]);

        try {
            $destination = Destination::findOrFail($id);

            DB::transaction(function () use ($request, $destination) {
                $featuredImage = $destination->featured_image;
                if ($request->featured_image instanceof UploadedFile) {
                    $request->validate([
                        "featured_image" => "image|mimes:jpeg,png,jpg,gif,svg|max:2048",
                    ]);
                    $featuredImage = time() . '_' . $request->featured_image->getClientOriginalName();
                    $request->featured_image->move(storage_path('destinations'), $featuredImage);
                }
                if ($request->featured_image == null) {
                    $featuredImage = null;
                }

                $coverImage = $destination->cover_image;
                if ($request->cover_image instanceof UploadedFile) {
                    $request->validate([
                        "cover_image" => "image|mimes:jpeg,png,jpg,gif,svg|max:2048",
                    ]);
                    $coverImage = time() . '_' . $request->cover_image->getClientOriginalName();
                    $request->cover_image->move(storage_path('destinations'), $coverImage);
                }
                if ($request->cover_image == null) {
                    $coverImage = null;
                }

                $metaImage = $destination->meta_image;
                if ($request->meta_image instanceof UploadedFile) {
                    $request->validate([
                        "meta_image" => "image|mimes:jpeg,png,jpg,gif,svg|max:2048",
                    ]);
                    $metaImage = time() . '_' . $request->meta_image->getClientOriginalName();
                    $request->meta_image->move(storage_path('destinations'), $metaImage);
                }
                if ($request->meta_image == null) {
                    $metaImage = null;
                }

                $destination->update([
                    'name' => $request->name,
                    'slug' => $request->slug,
                    'duration' => $request->duration,

                    'subtitle' => $request->subtitle,
                    'subdescription' => $request->subdescription,

                    'short_description' => $request->short_description,
                    'description' => $request->description,
                    'blocks' => $request->blocks,
                    'sortorder' => $request->sortorder ?? 0,
                    'featured_image' => $featuredImage,
                    'featured_alt' => $request->featured_alt,
                    'cover_image' => $coverImage,
                    'cover_alt' => $request->cover_alt,
                    'status' => $request->status,

                    'meta_title' => $request->meta_title,
                    'meta_description' => $request->meta_description,
                    'meta_keywords' => $request->meta_keywords,
                    'meta_image' => $metaImage,
                    'meta_alt' => $request->meta_alt,

                    'canonical_url' => $request->canonical_url,
                    'structured_data' => $request->structured_data,

                    'attributes' => $request->attributes ? json_encode($request->attributes) : null,
                ]);
            });
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Destination update failed.');
        }

        return redirect()->back()->with('success', 'Destination updated successfully.');
    }

    public function destroy($id)
    {
        $dest = Destination::find($id);
        if ($dest) {
            $dest->delete();
        }
        return redirect()->back()->with('success', 'Destination deleted.');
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
