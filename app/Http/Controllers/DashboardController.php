<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Booking;
use App\Models\CmsPage;
use App\Models\Listing;
use App\Models\Partner;
use App\Models\Review;
use App\Models\SiteService;
use App\Models\User;
use App\Support\ImageStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            $filters = $request->validate([
                'search' => ['nullable', 'string', 'max:120'],
                'role' => ['nullable', Rule::in(['admin', 'landlord', 'agency', 'tenant'])],
                'status' => ['nullable', Rule::in(['active', 'suspended'])],
            ]);
            $registrationMonths = collect(range(5, 0))->map(function (int $monthsAgo): array {
                $month = Carbon::now()->startOfMonth()->subMonths($monthsAgo);

                return [
                    'label' => $month->translatedFormat('M'),
                    'count' => User::whereYear('created_at', $month->year)->whereMonth('created_at', $month->month)->count(),
                ];
            });

            $usersQuery = User::query();
            if (! empty($filters['search'])) {
                $usersQuery->where(function ($query) use ($filters): void {
                    $query->where('name', 'like', '%'.$filters['search'].'%')
                        ->orWhere('email', 'like', '%'.$filters['search'].'%');
                });
            }
            if (! empty($filters['role'])) {
                $usersQuery->where('role', $filters['role']);
            }
            if (! empty($filters['status'])) {
                $usersQuery->where('status', $filters['status']);
            }

            return view('dashboard.admin', [
                'usersCount' => User::count(),
                'activeUsersCount' => User::where('status', 'active')->count(),
                'inactiveUsersCount' => User::where('status', '!=', 'active')->count(),
                'listingsCount' => Listing::count(), 'bookingsCount' => Booking::count(),
                'registrationMonths' => $registrationMonths,
                'pendingListings' => Listing::where('status', 'pending')->with('owner', 'agency')->latest()->get(),
                'pendingAgencies' => Agency::where('status', 'pending')->with('user')->latest()->get(),
                'pendingReviews' => Review::where('status', 'pending')->with('author', 'listing')->latest()->get(),
                'users' => $usersQuery->latest()->paginate(10)->withQueryString(),
                'recentUsers' => User::latest()->take(5)->get(),
                'partners' => Partner::latest()->get(),
                'pages' => CmsPage::latest()->get(),
                'services' => SiteService::orderBy('sort_order')->get(),
            ]);
        }
        if ($user->role === 'tenant') {
            return view('dashboard.tenant', [
                'bookings' => $user->bookings()->with('listing')->latest()->get(),
                'favorites' => $user->favorites()->publiclyVisible()->with('photos', 'rates')->get(),
            ]);
        }
        if ($user->role === 'agency') {
            $user->load('agency');
        }
        $ownedListings = Listing::where('owner_id', $user->id)->orWhere('agency_id', $user->agency?->id ?? 0);

        return view('dashboard.owner', [
            'listings' => $ownedListings->withCount('bookings')->latest()->get(),
            'bookings' => Booking::whereHas('listing', fn ($q) => $q->where('owner_id', $user->id)->orWhere('agency_id', $user->agency?->id ?? 0))->with('listing', 'tenant')->latest()->get(),
            'agency' => $user->agency,
            'income' => Booking::whereHas('listing', fn ($q) => $q->where('owner_id', $user->id)->orWhere('agency_id', $user->agency?->id ?? 0))->where('status', 'confirmed')->sum('total_price'),
            'receivedReviews' => Review::whereHas('listing', fn ($q) => $q->where('owner_id', $user->id)->orWhere('agency_id', $user->agency?->id ?? 0))->where('status', 'approved')->with('listing', 'author')->latest()->take(8)->get(),
        ]);
    }

    public function profile(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$request->user()->id],
            'phone' => ['nullable', 'string', 'max:30'], 'address' => ['nullable', 'string', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'current_password' => ['required_with:password', 'nullable', 'current_password'],
            'password' => ['nullable', 'confirmed', 'min:8'],
        ]);
        if ($request->hasFile('avatar')) {
            $data['avatar_path'] = ImageStorage::store($request->file('avatar'), 'avatars');
        }
        unset($data['avatar']);
        unset($data['current_password']);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $request->user()->update($data);

        return back()->with('status', 'Profil mis à jour.');
    }

    public function favorite(Request $request, Listing $listing)
    {
        abort_unless($request->user()->role === 'tenant', 403);
        $request->user()->favorites()->toggle($listing->id);

        return back()->with('status', 'Favoris mis à jour.');
    }
}
