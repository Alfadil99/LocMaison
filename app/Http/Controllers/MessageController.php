<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Listing;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(Request $request): View
    {
        $messages = Message::where('sender_id', $request->user()->id)->orWhere('recipient_id', $request->user()->id)
            ->with(['sender', 'recipient', 'listing'])->latest()->paginate(30);
        return view('messages.index', compact('messages'));
    }

    public function thread(Request $request, User $user): View
    {
        abort_if($user->id === $request->user()->id, 404);
        $exists = Message::where(fn ($q) => $q->where('sender_id', $request->user()->id)->where('recipient_id', $user->id))
            ->orWhere(fn ($q) => $q->where('sender_id', $user->id)->where('recipient_id', $request->user()->id))->exists();
        abort_unless($exists, 404);
        Message::where('sender_id', $user->id)->where('recipient_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);
        $messages = Message::where(fn ($q) => $q->where('sender_id', $request->user()->id)->where('recipient_id', $user->id))
            ->orWhere(fn ($q) => $q->where('sender_id', $user->id)->where('recipient_id', $request->user()->id))
            ->with('listing')->oldest()->get();
        $listingId = $request->integer('listing') ?: $messages->last()?->listing_id;
        $bookingId = $messages->last()?->booking_id;
        return view('messages.thread', compact('messages', 'user', 'listingId', 'bookingId'));
    }

    public function store(Request $request, User $recipient)
    {
        abort_if($recipient->id === $request->user()->id, 404);
        $data = $request->validate([
            'body' => ['required', 'string', 'min:1', 'max:3000'],
            'listing_id' => ['required', 'integer', 'exists:listings,id'],
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
        ]);
        $listing = Listing::findOrFail($data['listing_id']);
        $ownerId = $listing->agency?->user_id ?? $listing->owner_id;

        if ($request->user()->role === 'tenant') {
            abort_unless($recipient->id === $ownerId && $listing->status === 'approved' && $listing->is_active, 403);
            $booking = null;
        } else {
            abort_unless($ownerId === $request->user()->id, 403);
            $booking = isset($data['booking_id'])
                ? Booking::whereKey($data['booking_id'])->where('listing_id', $listing->id)->where('tenant_id', $recipient->id)->firstOrFail()
                : null;
            if (! $booking) {
                $startedByTenant = Message::where('listing_id', $listing->id)->where('sender_id', $recipient->id)->where('recipient_id', $request->user()->id)->exists();
                abort_unless($startedByTenant && $recipient->role === 'tenant', 403);
            }
        }

        Message::create([
            'listing_id' => $listing->id, 'booking_id' => $booking?->id,
            'sender_id' => $request->user()->id, 'recipient_id' => $recipient->id, 'body' => $data['body'],
        ]);
        return redirect()->route('messages.thread', ['user' => $recipient->id, 'listing' => $listing->id])->with('status', 'Message envoyé.');
    }
}
