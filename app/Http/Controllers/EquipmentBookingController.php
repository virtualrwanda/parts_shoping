<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EquipmentBookingController extends Controller
{
    public function index(Request $request)
    {
        $machines = config('equipment');
        $listings = DB::table('machine_listings')->orderBy('name')->get();
        $bookings = $request->user()
            ? DB::table('equipment_bookings as bookings')
                ->leftJoin('machine_listings as models', 'models.id', '=', 'bookings.listing_id')
                ->select('bookings.*', 'models.name as machine_name')
                ->where('bookings.user_id', $request->user()->id)->latest('bookings.id')->paginate(10)
            : null;

        return view('shop.equipment', compact('machines', 'bookings', 'listings'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'listing_id' => 'nullable|integer|exists:machine_listings,id',
            'machine' => ['required', Rule::in(array_keys(config('equipment')))],
            'location' => 'required|string|max:255',
            'activity' => 'required|string|max:255',
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.now('Africa/Kigali')->toDateString()],
            'duration' => 'required|integer|between:1,10000',
            'duration_unit' => 'required|in:hours,days',
            'land_size' => 'required|numeric|decimal:0,3|between:0.001,999999999',
            'land_unit' => 'required|in:m²,ha,acres',
        ]);

        if (!empty($data['listing_id'])) {
            $listing = DB::table('machine_listings')->where('id', $data['listing_id'])->first();
            if (!$listing || $listing->machine !== $data['machine']) {
                throw \Illuminate\Validation\ValidationException::withMessages(['listing_id' => 'Choose a machine matching the equipment type.']);
            }
            $data['unit_price'] = $data['duration_unit'] === 'hours' ? $listing->hourly_rate : $listing->daily_rate;
            $data['booking_total'] = $data['unit_price'] * $data['duration'];
        }
        DB::table('equipment_bookings')->insert($data + [
            'user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return redirect()->route('equipment.index')->with('success', 'Your equipment request was received. Check its status below.');
    }

    public function manage()
    {
        $bookings = DB::table('equipment_bookings as bookings')
            ->join('users', 'users.id', '=', 'bookings.user_id')
            ->leftJoin('machine_listings as models', 'models.id', '=', 'bookings.listing_id')
            ->select('bookings.*', 'users.name', 'users.email', 'models.name as machine_name')
            ->latest('bookings.id')->paginate(20);

        $listings = DB::table('machine_listings')->latest('id')->get();
        return view('admin.equipment', compact('bookings', 'listings'));
    }

    public function publish(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'machine' => ['required', Rule::in(array_keys(config('equipment')))],
            'hourly_rate' => 'required|integer|min:1|max:100000000',
            'daily_rate' => 'required|integer|min:1|max:100000000',
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);
        $data['image'] = $request->file('image')->store('machines', 'public');
        abort_unless($data['image'], 503, 'The machine photo could not be stored.');
        try {
            DB::table('machine_listings')->insert($data + ['created_at' => now(), 'updated_at' => now()]);
        } catch (\Throwable $error) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($data['image']);
            throw $error;
        }
        return redirect()->route('admin.equipment.index')->with('success', 'Machine published for booking.');
    }

    public function decide(Request $request, int $id)
    {
        $data = $request->validate(['status' => 'required|in:confirmed,declined']);
        $changed = DB::table('equipment_bookings')->where('id', $id)->where('status', 'requested')
            ->update($data + ['updated_at' => now()]);

        return back()->with($changed ? 'success' : 'error', $changed ? 'Booking updated.' : 'This request is no longer pending.');
    }
}
