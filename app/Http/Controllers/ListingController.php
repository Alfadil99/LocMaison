<?php

namespace App\Http\Controllers;

use App\Models\Amenity;
use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use App\Support\ImageStorage;

class ListingController extends Controller
{
    public function index(Request $request): View
    {
        $query = Listing::publiclyVisible()->with(['photos', 'rates', 'owner', 'agency', 'amenities']);
        $query->when($request->filled('city'), fn ($q) => $q->where(fn ($q) => $q->where('city', 'ilike', '%'.$request->string('city').'%')->orWhere('district', 'ilike', '%'.$request->string('city').'%')));
        $query->when($request->filled('type'), fn ($q) => $q->where('property_type', $request->string('type')));
        $query->when($request->filled('bedrooms'), fn ($q) => $q->where('bedrooms', '>=', (int) $request->input('bedrooms')));
        $query->when($request->filled('period'), fn ($q) => $q->whereHas('rates', fn ($rates) => $rates->where('period', $request->input('period'))));
        $query->when($request->filled('max_price'), fn ($q) => $q->whereHas('rates', fn ($rates) => $rates->where('price', '<=', (float) $request->input('max_price'))->when($request->filled('period'), fn ($r) => $r->where('period', $request->input('period')))));
        $query->when($request->filled('amenity'), fn ($q) => $q->whereHas('amenities', fn ($a) => $a->whereIn('amenities.id', (array) $request->input('amenity'))));

        return view('listings.index', ['listings' => $query->latest()->paginate(12)->withQueryString(), 'amenities' => Amenity::orderBy('name')->get()]);
    }

    public function show(Listing $listing): View
    {
        abort_unless(($listing->status === 'approved' && $listing->is_active) || auth()->user()?->isAdmin(), 404);
        $listing->load(['photos', 'rates', 'amenities', 'owner', 'agency', 'reviews' => fn ($q) => $q->where('status', 'approved')->with('author')->latest()]);

        return view('listings.show', compact('listing'));
    }

    public function create(): View
    {
        abort_unless(auth()->user()->role === 'landlord' || auth()->user()->role === 'agency', 403);
        return view('listings.create', ['amenities' => Amenity::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['landlord', 'agency'], true), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'], 'description' => ['required', 'string', 'min:30'],
            'property_type' => ['required', Rule::in(['house', 'apartment', 'studio', 'villa', 'room', 'commercial'])],
            'city' => ['required', 'string', 'max:100'], 'district' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'], 'bedrooms' => ['required', 'integer', 'min:0', 'max:50'],
            'bathrooms' => ['required', 'integer', 'min:0', 'max:50'], 'max_guests' => ['required', 'integer', 'min:1', 'max:100'],
            'rules' => ['nullable', 'string', 'max:5000'], 'rates' => ['required', 'array', 'min:1'],
            'rates.*.price' => ['required', 'numeric', 'min:1'], 'rates.*.period' => ['required', 'distinct', Rule::in(['daily', 'weekly', 'monthly', 'yearly'])],
            'photos' => ['nullable', 'array', 'max:10'], 'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'amenities' => ['nullable', 'array'], 'amenities.*' => ['integer', 'exists:amenities,id'],
        ]);

        $listing = $request->user()->listings()->create([
            ...collect($data)->except(['rates', 'photos', 'amenities'])->all(),
            'slug' => Str::slug($data['title']).'-'.Str::lower(Str::random(6)),
            'agency_id' => $request->user()->role === 'agency' ? $request->user()->agency?->id : null,
            'status' => 'pending',
        ]);
        foreach ($data['rates'] as $rate) $listing->rates()->create($rate + ['currency' => 'XOF']);
        $listing->amenities()->sync($data['amenities'] ?? []);
        foreach ($request->file('photos', []) as $index => $photo) $listing->photos()->create(['path' => ImageStorage::store($photo, 'listings'), 'sort_order' => $index]);

        return redirect()->route('dashboard')->with('status', 'Annonce envoyée à la modération.');
    }

    public function edit(Request $request, Listing $listing): View
    {
        $this->authorizeOwner($request, $listing);
        return view('listings.edit', compact('listing'));
    }

    public function update(Request $request, Listing $listing): RedirectResponse
    {
        $this->authorizeOwner($request, $listing);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'], 'description' => ['required', 'string', 'min:30'],
            'property_type' => ['required', Rule::in(['house', 'apartment', 'studio', 'villa', 'room', 'commercial'])],
            'city' => ['required', 'string', 'max:100'], 'district' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'], 'bedrooms' => ['required', 'integer', 'min:0', 'max:50'],
            'bathrooms' => ['required', 'integer', 'min:0', 'max:50'], 'max_guests' => ['required', 'integer', 'min:1', 'max:100'],
            'rules' => ['nullable', 'string', 'max:5000'], 'is_active' => ['nullable', 'boolean'],
            'photos' => ['nullable', 'array', 'max:10'], 'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $data['slug'] = Str::slug($data['title']).'-'.Str::lower(Str::random(6));
        $data['status'] = 'pending';
        $data['is_active'] = $request->boolean('is_active');
        unset($data['photos']);
        $listing->update($data);
        $sortOrder = (int) ($listing->photos()->max('sort_order') ?? -1) + 1;
        foreach ($request->file('photos', []) as $index => $photo) $listing->photos()->create(['path' => ImageStorage::store($photo, 'listings'), 'sort_order' => $sortOrder + $index]);
        return redirect()->route('dashboard')->with('status', 'Annonce mise à jour et renvoyée en modération.');
    }

    public function destroy(Request $request, Listing $listing): RedirectResponse
    {
        $this->authorizeOwner($request, $listing);
        foreach ($listing->photos as $photo) Storage::disk('public')->delete($photo->path);
        $listing->delete();
        return redirect()->route('dashboard')->with('status', 'Annonce supprimée.');
    }

    private function authorizeOwner(Request $request, Listing $listing): void
    {
        abort_unless($listing->owner_id === $request->user()->id || $listing->agency?->user_id === $request->user()->id, 403);
    }
}
