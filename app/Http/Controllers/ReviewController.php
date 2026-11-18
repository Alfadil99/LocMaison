<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Booking $booking)
    {
        abort_unless($request->user()->role === 'tenant' && $booking->tenant_id === $request->user()->id, 403);
        abort_unless($booking->status === 'confirmed' && $booking->ends_on->isPast(), 422, 'Vous pourrez laisser un avis après votre séjour.');
        $data = $request->validate(['rating' => ['required', 'integer', 'min:1', 'max:5'], 'body' => ['required', 'string', 'min:10', 'max:2000']]);
        $booking->listing->reviews()->create($data + ['author_id' => $request->user()->id, 'booking_id' => $booking->id, 'status' => 'pending']);
        return back()->with('status', 'Merci ! Votre avis sera publié après modération.');
    }
}
