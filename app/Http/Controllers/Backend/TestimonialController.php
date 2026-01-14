<?php

namespace App\Http\Controllers\Backend;

use Inertia\Inertia;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;


class TestimonialController extends Controller
{
    public function create(Request $request, $type, $id)
    {
        $testimonials = Testimonial::where('testimonialable_id', $id)->where('testimonialable_type', $this->getFullClassName($type))->get();

        return Inertia::render('Backend/Testimonial/Create', [
            'testimonialableId' => $id,
            'testimonialableType' => $type,
            'testimonials' => $testimonials->map(function ($testimonial) {
                return [
                    'id' => $testimonial->id,
                    'customer_name' => $testimonial->customer_name,
                    'message' => $testimonial->message,
                    'status' => $testimonial->status,
                    'sort_order' => $testimonial->sort_order,
                    'image_url' => $testimonial->image_url_full,
                    'video_url' => $testimonial->video_url,
                    'review' => $testimonial->review,
                ];
            }),
        ]);
    }

    public function store(Request $request, $type, $id)
    {
        $rules = [
            'testimonials' => 'nullable|array',
            'testimonials.*.id' => 'nullable|integer',
            'testimonials.*.customer_name' => 'required|string|max:255',
            'testimonials.*.message' => 'required|string',
            'testimonials.*.status' => 'required|boolean',
            'testimonials.*.sort_order' => 'required|integer',
            'testimonials.*.video_url' => 'nullable|string|max:255',
            'testimonials.*.image_url' => 'nullable|max:2048', // 1MB max
            'testimonials.*.review' => 'required|between:1,5',
        ];

        // make validator
        $validator = Validator::make($request->all(), $rules);

        // check if validator fails
        if ($validator->fails()) {

            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Validation failed. Please check your input.');
        }

        $testimonialIds = []; // collect processed testimonial IDs

        foreach ($request->testimonials as $index => $testimonialData) {

            $oldtestimonial = null;
            if ($testimonialData['id']) {
                $oldtestimonial = Testimonial::where('testimonialable_id', $id)->where('testimonialable_type', $this->getFullClassName($type))->where('id', $testimonialData['id'])->first();
            }
            $image_url = $oldtestimonial?->image_url ?? null;
            if ($testimonialData['image_url']) {
                // if image_url is instantiate UploadedFile
                if ($testimonialData['image_url'] instanceof UploadedFile) {
                    $request->validate([
                        'testimonials.' . $index . '.image_url' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
                    ]);
                    $image_url = time() . '_' . $testimonialData['image_url']->getClientOriginalName();
                    $testimonialData['image_url']->move(storage_path('testimonials'), $image_url);
                }
            }

            $testimonial = Testimonial::updateOrCreate(
                ['id' => $testimonialData['id'] ?? null,],
                [
                    'customer_name' => $testimonialData['customer_name'],
                    'message' => $testimonialData['message'],
                    'status' => $testimonialData['status'],
                    'sort_order' => $testimonialData['sort_order'],
                    'post_id' => $id,
                    'image_url' => $image_url ?? null,
                    'video_url' => $testimonialData['video_url'] ?? null,
                    'review' => $testimonialData['review'] ?? null,
                    'testimonialable_id' => $id,
                    'testimonialable_type' => $this->getFullClassName($type),
                ]
            );

            $testimonialIds[] = $testimonial->id; // Save the ID
        }

        Testimonial::where('testimonialable_id', $id)
            ->where('testimonialable_type', $this->getFullClassName($type))
            ->whereNotIn('id', $testimonialIds)
            ->delete();

        return redirect()->back()->with('success', 'Testimonials updated.');
    }


    private function getFullClassName($type)
    {
        return 'App\Models\\' . ucfirst($type);
    }
}
