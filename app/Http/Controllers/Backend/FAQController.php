<?php

namespace App\Http\Controllers\Backend;

use App\Models\FAQ;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class FAQController extends Controller
{
    // Show the form for creating FAQs for a specific type (Blog, Destination, Page)
    public function create($type, $id)
    {
        $faqs = FAQ::where('faqable_id', $id)->where('faqable_type', $this->getFullClassName($type))->get();
        return inertia('Backend/FAQs/Create', [
            'faqableType' => $type,
            'faqableId' => $id,
            'faqs' => $faqs ?? [],
        ]);
    }

    // Store new FAQs
    public function store(Request $request, $type, $id)
    {
        $validated = $request->validate([
            'faqs' => 'nullable|array',
            'faqs.*.question' => 'required|string|max:255',
            'faqs.*.answer' => 'required|string',
            'faqs.*.sort_order' => 'required|integer',
            'faqs.*.status' => 'required|boolean',
        ]);

        // delete all existing FAQs
        FAQ::where('faqable_id', $id)->where('faqable_type', $this->getFullClassName($type))->delete();

        foreach ($validated['faqs'] as $faqData) {
            FAQ::create([
                'question' => $faqData['question'],
                'answer' => $faqData['answer'],
                'sort_order' => $faqData['sort_order'],
                'status' => $faqData['status'],
                'faqable_id' => $id,
                'faqable_type' => $this->getFullClassName($type),
            ]);
        }

        return redirect()->route('admin.faqs.create', ['type' => $type, 'id' => $id])
            ->with('success', 'FAQs updated.');
    }

    private function getFullClassName($type)
    {
        return 'App\Models\\' . ucfirst($type);
    }
}
