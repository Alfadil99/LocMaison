<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function store(Request $request, Listing $listing): RedirectResponse
    {
        abort_unless($request->user()->role === 'tenant', 403);
        $data = $request->validate([
            'rate_id' => ['required', Rule::exists('rental_rates', 'id')->where('listing_id', $listing->id)],
            'starts_on' => ['required', 'date', 'after_or_equal:today'], 'ends_on' => ['required', 'date', 'after:starts_on'],
            'tenant_message' => ['nullable', 'string', 'max:2000'],
        ]);

        $booking = DB::transaction(function () use ($request, $listing, $data) {
            $lockedListing = Listing::whereKey($listing->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedListing->status === 'approved' && $lockedListing->is_active, 404);
            $rate = $lockedListing->rates()->whereKey($data['rate_id'])->firstOrFail();
            $days = Carbon::parse($data['starts_on'])->diffInDays(Carbon::parse($data['ends_on']));
            $units = match ($rate->period) {
                'daily' => $days,
                'weekly' => (int) ceil($days / 7),
                'monthly' => (int) ceil($days / 30),
                'yearly' => (int) ceil($days / 365),
                default => 0,
            };
            abort_if($units < $rate->minimum_units, 422, 'La durée choisie est inférieure à la durée minimale de location.');

            $overlap = Booking::where('listing_id', $lockedListing->id)
                ->whereIn('status', ['pending', 'confirmed'])
                ->where('starts_on', '<', $data['ends_on'])
                ->where('ends_on', '>', $data['starts_on'])->exists();
            abort_if($overlap, 422, 'Ce logement est déjà demandé ou réservé pour ces dates.');

            return Booking::create([
                ...$data, 'listing_id' => $lockedListing->id, 'tenant_id' => $request->user()->id,
                'units' => $units, 'unit_price' => $rate->price, 'total_price' => $rate->price * $units,
                'currency' => $rate->currency, 'status' => 'pending',
            ]);
        });

        return redirect()->route('dashboard')->with('status', 'Votre demande a été envoyée. Le bailleur doit la confirmer.');
    }

    public function updateStatus(Request $request, Booking $booking): RedirectResponse
    {
        $user = $request->user();
        $booking->load('listing');
        abort_unless($user->isAdmin() || $booking->listing->owner_id === $user->id || $booking->listing->agency?->user_id === $user->id, 403);
        $data = $request->validate(['status' => ['required', Rule::in(['confirmed', 'rejected', 'cancelled'])]]);
        if ($data['status'] === 'confirmed') {
            $overlap = Booking::where('listing_id', $booking->listing_id)->where('id', '!=', $booking->id)
                ->whereIn('status', ['pending', 'confirmed'])->where('starts_on', '<', $booking->ends_on)
                ->where('ends_on', '>', $booking->starts_on)->exists();
            if ($overlap) return back()->withErrors(['status' => 'Une autre demande chevauche ces dates.']);
        }
        $booking->update($data);
        return back()->with('status', 'Demande mise à jour.');
    }
}
