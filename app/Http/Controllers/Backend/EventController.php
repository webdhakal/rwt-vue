<?php

namespace App\Http\Controllers\Backend;

use Inertia\Inertia;
use App\Models\Event;
use PHPUnit\Exception;
use Illuminate\Http\Request;
use App\Models\EventParticipants;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;


class EventController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'direction' => ['in:asc,desc'],
            'field' => ['in:name'],
        ]);
        $query = Event::query();

        if (request()->has(['type'])) {
            $query->where('type', request('type'));
        }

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
            'Backend/Event/Index',
            [
                'events' => $query->paginate(10),
                'filters' => request()->all(['search', 'field', 'direction']),
            ]
        );
    }

    public function create(Request $request)
    {
        $response = [
            'create_type' => 'Normal',
        ];
        return Inertia::render(
            'Backend/Event/Create',
            $response
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            "title" => "required",
            "slug" => "required|unique:events",
            "description" => "required",
            'featured_image' => "required|image|mimes:jpeg,png,jpg,gif,svg|max:2048",
            "cover_image" => "nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048",
            "meta_image" => "nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048",
        ]);

        try {

            DB::transaction(function () use ($request) {

                $featuredImage = null;
                if ($request->hasFile('featured_image')) {
                    $featuredImage = time() . '_' . $request->featured_image->getClientOriginalName();
                    $request->featured_image->move(storage_path('events'), $featuredImage);
                }

                $coverImage = null;
                if ($request->hasFile('cover_image')) {
                    $coverImage = time() . '_' . $request->cover_image->getClientOriginalName();
                    $request->cover_image->move(storage_path('events'), $coverImage);
                }

                // Handle meta image upload
                $metaImage = null;
                if ($request->hasFile('meta_image')) {
                    $metaImage = time() . '_' . $request->meta_image->getClientOriginalName();
                    $request->meta_image->move(storage_path('events'), $metaImage);
                }


                //for travel packages
                $event = Event::create([

                    //events details
                    'title' => $request->title,
                    'slug' => $request->slug,
                    'subtitle' => $request->subtitle,
                    'subdescription' => $request->subdescription,
                    'short_description' => $request->short_description,
                    'description' => $request->description,
                    'featured_image' => $featuredImage,
                    'featured_alt' => $request->featured_alt ?? '',
                    'cover_image' => $coverImage,
                    'cover_alt' => $request->cover_alt,
                    'type' => 'normal',
                    'eventDate' => $request->eventDate ?? null,
                    'lastDate' => $request->lastDate ?? null,
                    'address' => $request->address ?? '',
                    'status' => $request->status ?? 1,

                    #seo details
                    'meta_keywords' => $request->meta_keywords,
                    'meta_title' => $request->meta_title,
                    'meta_description' => $request->meta_description,
                    'canonical_url' => $request->canonical_url,
                    'structured_data' => $request->structured_data,
                    'meta_image' => $metaImage, // Added meta image
                    'meta_alt' => $request->meta_alt ?? '',
                ]);
            });
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Event created failed.');
        }
        return redirect()->route('admin.event')->with('success', 'Event created successfully.');
    }

    public function edit(Request $request, $id)
    {
        $event = Event::findOrFail($id);
        $response = [
            'event' => $event,
        ];
        return Inertia::render(
            'Backend/Event/Create',
            $response
        );
    }


    public function details(Request $request, $id)
    {
        if (!$request->has('tab')) {
            // add query string to the url
            return redirect()->route('admin.event.details', ['id' => $id, 'tab' => 'Categories']);
        }
        $event = Event::with(['eventcategories', 'eventgalleries.gallery', 'eventjuries', 'eventparticipants.category', 'eventsponsors'])
            ->where('type', 'festival')->findOrFail($id);
        // dd($event);
        return Inertia::render(
            'Backend/Event/Details',
            [
                'event' => $event,
                'filters' => request()->all(['tab']),
            ]
        );
    }

    public function view(Request $request, $id)
    {
        $event = Event::with('eventcategories')->findOrFail($id);
        return Inertia::render(
            'Backend/Event/Create',
            [
                'event' => $event,
                'create_type' => $event->type
            ]
        );
    }



    public function update(Request $request, $id)
    {
        $request->validate([
            "title" => "required",
            "slug" => "required|unique:events,slug," . $id,
            "description" => "required",
            'eventDate' => 'required',
            'lastDate' => 'required',
            'address' => 'required',
        ]);

        try {
            $prevEvent = Event::findOrFail($id);
            DB::transaction(function () use ($request, $prevEvent) {
                $featuredImage = $prevEvent->featured_image;
                if ($request->featured_image instanceof UploadedFile) {
                    $request->validate([
                        "featured_image" => "image|mimes:jpeg,png,jpg,gif,svg|max:2048",
                    ]);
                    $featuredImage = time() . '_' . $request->featured_image->getClientOriginalName();
                    $request->featured_image->move(storage_path('events'), $featuredImage);
                }
                if ($request->featured_image == null) {
                    $featuredImage = null;
                }

                $coverImage = $prevEvent->cover_image;
                if ($request->cover_image instanceof UploadedFile) {
                    $request->validate([
                        "cover_image" => "image|mimes:jpeg,png,jpg,gif,svg|max:2048",
                    ]);
                    $coverImage = time() . '_' . $request->cover_image->getClientOriginalName();
                    $request->cover_image->move(storage_path('events'), $coverImage);
                }
                if ($request->cover_image == null) {
                    $coverImage = null;
                }



                $metaImage = $prevEvent->meta_image;
                if ($request->meta_image instanceof UploadedFile) {
                    $request->validate([
                        "meta_image" => "image|mimes:jpeg,png,jpg,gif,svg|max:2048",
                    ]);
                    $metaImage = time() . '_' . $request->meta_image->getClientOriginalName();
                    $request->meta_image->move(storage_path('events'), $metaImage);
                }
                if ($request->meta_image == null) {
                    $metaImage = null;
                }

                $requestData = [
                    //events details
                    'title' => $request->title,
                    'slug' => $request->slug,
                    'subtitle' => $request->subtitle,
                    'subdescription' => $request->subdescription,
                    'featured_image' => $featuredImage,
                    'featured_alt' => $request->featured_alt ?? '',
                    'cover_image' => $coverImage,
                    'cover_alt' => $request->cover_alt,
                    'short_description' => $request->short_description,
                    'description' => $request->description,
                    'type' => $request->type ?? 'normal',
                    'eventDate' => $request->eventDate ?? null,
                    'lastDate' => $request->lastDate ?? null,
                    'address' => $request->address ?? '',
                    'status' => $request->status ?? 1,

                    #seo details
                    'meta_keywords' => $request->meta_keywords,
                    'meta_title' => $request->meta_title,
                    'meta_description' => $request->meta_description,
                    'meta_image' => $metaImage, // Added meta image
                    'meta_alt' => $request->meta_alt ?? '',
                    'canonical_url' => $request->canonical_url,
                    'structured_data' => $request->structured_data,

                ];


                $prevEvent->update($requestData);
            });
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Event update failed.');
        }
        return redirect()->route('admin.event')->with('success', 'Event updated.');
    }

    public function participantStore(Request $request, $id = null)
    {
        $request->validate([
            "name" => "required",
            "phone" => "required",
            "song_name" => "required",
            'cat_id' => "required",
            "photo" => "required",
        ]);

        try {
            DB::transaction(function () use ($request, $id) {

                $existing = null;
                if ($id) {
                    $existing = EventParticipants::findOrFail($id);
                }

                $imageName = null;

                $data = [
                    'name' => $request->name,
                    'phone' => $request->phone,
                    'ref_code' => $request->ref_code,
                    'song_name' => $request->song_name,
                    'cat_id' => $request->cat_id,
                    'rank' => $request->rank ?? '',
                    'status' => $request->status
                ];

                if ($request?->photo ?? []) {
                    if ($request->photo[0] instanceof \Illuminate\Http\UploadedFile) {
                        $imageName = time() . '_' . $request->photo[0]->getClientOriginalName();
                        $request->photo[0]->move(storage_path('participants'), $imageName);
                        $data['photo'] = $imageName;
                    }
                }

                if ($existing) {
                    // update
                    $existing->update($data);
                } else {
                    //create
                    $data['event_id'] = $request->event_id;
                    EventParticipants::create($data);
                }
            });
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Participants failed to add.');
        }
        return redirect()->back()->with('success', 'Participant ' . ($id ? 'updated' : 'added') . ' successfully.');
    }

    public function destroy($id)
    {
        $event = Event::find($id);
        if ($event) {
            $event->delete();
        }
        return redirect()->back()->with('success', 'Event deleted successfully.');
    }
}
