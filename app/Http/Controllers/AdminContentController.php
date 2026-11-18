<?php

namespace App\Http\Controllers;

use App\Models\CmsPage;
use App\Models\Partner;
use App\Models\SiteService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Support\ImageStorage;
use Illuminate\Validation\Rule;

class AdminContentController extends Controller
{
    public function partner(Request $request, ?Partner $partner = null)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:160'], 'description' => ['nullable', 'string', 'max:3000'], 'website' => ['nullable', 'url', 'max:255'], 'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'], 'is_active' => ['nullable', 'boolean']]);
        if ($request->hasFile('logo')) $data['logo_path'] = ImageStorage::store($request->file('logo'), 'partners');
        unset($data['logo']);
        $data['is_active'] = $request->boolean('is_active');
        if ($partner?->exists) $partner->update($data); else Partner::create($data);
        return back()->with('status', 'Partenaire enregistré.');
    }

    public function deletePartner(Partner $partner) { $partner->delete(); return back()->with('status', 'Partenaire supprimé.'); }

    public function page(Request $request, ?CmsPage $page = null)
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:180'], 'content' => ['required', 'string'], 'is_published' => ['nullable', 'boolean']]);
        $data['slug'] = Str::slug($data['title']);
        $slugExists = CmsPage::where('slug', $data['slug'])->when($page?->exists, fn ($query) => $query->where('id', '!=', $page->id))->exists();
        if ($slugExists) return back()->withErrors(['title' => 'Une page avec ce titre existe déjà.'])->withInput();
        $data['is_published'] = $request->boolean('is_published');
        $data['published_at'] = $data['is_published'] ? now() : null;
        $data['author_id'] = $request->user()->id;
        if ($page?->exists) $page->update($data); else CmsPage::create($data);
        return back()->with('status', 'Page enregistrée.');
    }

    public function deletePage(CmsPage $page) { $page->delete(); return back()->with('status', 'Page supprimée.'); }

    public function service(Request $request, ?SiteService $service = null)
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:160'], 'description' => ['required', 'string', 'max:2000'], 'icon' => ['nullable', 'string', 'max:40'], 'sort_order' => ['nullable', 'integer', 'min:0'], 'is_published' => ['nullable', 'boolean']]);
        $data['is_published'] = $request->boolean('is_published');
        if ($service?->exists) $service->update($data); else SiteService::create($data);
        return back()->with('status', 'Service enregistré.');
    }

    public function deleteService(SiteService $service) { $service->delete(); return back()->with('status', 'Service supprimé.'); }
}
