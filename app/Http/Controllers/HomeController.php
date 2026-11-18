<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Listing;
use App\Models\SiteService;
use App\Models\Partner;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('home', [
            'listings' => Listing::publiclyVisible()->with(['photos', 'rates', 'owner', 'agency'])->latest()->take(6)->get(),
            'services' => SiteService::where('is_published', true)->orderBy('sort_order')->take(3)->get(),
            'agencies' => Agency::where('status', 'approved')->latest()->take(4)->get(),
            'partners' => Partner::where('is_active', true)->latest()->get(),
        ]);
    }
}
