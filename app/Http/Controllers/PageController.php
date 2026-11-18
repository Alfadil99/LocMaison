<?php

namespace App\Http\Controllers;

use App\Models\CmsPage;
use App\Models\SiteService;

class PageController extends Controller
{
    public function about() { return view('pages.show', ['page' => CmsPage::where('slug', 'about')->where('is_published', true)->first() ?? (object) ['title' => 'À propos de LocMaison', 'content' => '<p>LocMaison rapproche bailleurs, locataires et agences autour d’une location plus simple, transparente et humaine.</p>']]); }
    public function show(string $slug) { $page = CmsPage::where('slug', $slug)->where('is_published', true)->firstOrFail(); return view('pages.show', compact('page')); }
    public function services() { return view('pages.services', ['services' => SiteService::where('is_published', true)->orderBy('sort_order')->get()]); }
}
