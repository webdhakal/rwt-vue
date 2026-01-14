<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\Location;
use Illuminate\Http\Request;
use Inertia\Inertia;
use PHPUnit\Exception;


class BookingController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'direction' => ['in:asc,desc'],
            'field' => ['in:title'],
            'status' => ['nullable', 'in:0,1,2'],
        ]);
        $query = Booking::query();

        if (request()->has('status')) {
            $query->where('status', request('status'));
        }

        if (request()->has('source')) {
            $query->where('type', request('source'));
        }

        if (request()->has(['search'])) {
            $searchVal = '%' . request('search') . '%';
            $query->where('name', 'LIKE', $searchVal)
                ->orWhere('phone', 'LIKE', $searchVal)
                ->orWhere('email', 'LIKE', $searchVal);
        }



        if (request()->has(['field', 'direction'])) {
            $query->orderBy(request('field'), request('direction'));
        } else {
            $query->orderByDesc('id');
        }

        return Inertia::render(
            'Backend/Booking/Index',
            [
                'bookings' => $query->with('documents')->paginate(),
                'destinations' => Destination::select('id', 'name')->get(),
                'offices' => Location::select('id', 'name')->get(),
                'filters' => request()->all(['search', 'field', 'direction', 'status', 'source']),
            ]
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'email' => 'required|email',
            'phone' => 'required',
        ]);

        try {
            Booking::create([
                'type' => 'general',
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'destination' => $request->destination,
                'study' => $request->study,
                'office' => $request->office,
                'intake' => $request->intake,
                'consent' => $request->consent,
                'status' => $request->status ?? 0,
            ]);
        } catch (Exception $e) {
            return redirect()->route('admin.booking')->with('error', 'Booking created failed.');
        }
        return redirect()->route('admin.booking')->with('success', 'Booking created.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required',
            'email' => 'required|email',
            'phone' => 'required',
        ]);

        try {
            $booking = Booking::find($id);
            $booking->update([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'destination' => $request->destination,
                'study' => $request->study,
                'office' => $request->office,
                'intake' => $request->intake,
                'consent' => $request->consent,
                'status' => $request->status ?? 0,
            ]);
        } catch (Exception $e) {
            return redirect()->route('admin.booking')->with('error', 'Booking updated failed.');
        }
        return redirect()->route('admin.booking')->with('success', 'Booking updated.');
    }

    public function destroy(Request $request, $id)
    {
        try {
            Booking::findOrFail($id)->delete();
        } catch (Exception $e) {
            return redirect()->route('admin.booking')->with('error', 'Booking deleted failed.');
        }
        return redirect()->route('admin.booking')->with('success', 'Booking deleted.');
    }
}
