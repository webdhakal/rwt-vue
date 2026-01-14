<?php

namespace App\Http\Controllers\Backend;

use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\EmailRecepient;

class EmailRecepientController extends Controller
{
    public function index()
    {
        $sliders = EmailRecepient::paginate(10)->withQueryString();
        return Inertia::render('Backend/EmailRecepient/Index', [
            'sliders' => $sliders,
        ]);
    }

    public function create()
    {
        return Inertia::render('Backend/EmailRecepient/Create');
    }

    public function store(Request $request)
    {
        $this->validate(
            request(),
            [
                "cc" => 'required',
                "bcc.*.email" => 'required',
            ],
            [],
            [
                'bcc.*.email' => 'Bcc Email',
            ] // for nice names
        );

        DB::transaction(function () use ($request) {


            EmailRecepient::create([
                'cc' => $request->input('cc'),
                'bcc' => $request->input('bcc'),
            ]);
        });

        return redirect()->route('admin.email')->with('success', 'Email recepient created successfully');
    }

    public function update(Request $request)
    {
        $this->validate(
            request(),
            [
                "cc" => 'required',
                "bcc.*.email" => 'required',
            ],
            [],
            [
                'bcc.*.email' => 'Bcc email',
            ] // for nice names
        );

        DB::transaction(
            function () use ($request) {

                $slider = EmailRecepient::findOrFail($request->input('emails_id'));

                $slider->update([
                    'cc' => $request->input('cc'),
                    'bcc' => $request->input('bcc'),
                ]);
            }
        );

        return redirect()->route('admin.email')->with('success', 'Email recepient updated successfully');
    }

    public function edit(Request $request, $id)
    {
        $sliders = EmailRecepient::find($id);
        return Inertia::render('Backend/EmailRecepient/Create', [
            'sliders' => $sliders
        ]);
    }

    public function servicearea_destroy($id)
    {
        $slider = EmailRecepient::find($id);
        $slider->delete();
        return redirect()->route('admin.email')->with('success', 'Email deleted successfully');
    }
}
