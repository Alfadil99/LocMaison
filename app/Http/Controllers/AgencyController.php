<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Support\ImageStorage;

class AgencyController extends Controller
{
    public function index(): View
    {
        return view('agencies.index', ['agencies' => Agency::where('status', 'approved')->withCount(['listings' => fn ($q) => $q->where('status', 'approved')->where('is_active', true)])->latest()->paginate(12)]);
    }

    public function show(Agency $agency): View
    {
        abort_unless($agency->status === 'approved', 404);
        return view('agencies.show', ['agency' => $agency->load(['listings' => fn ($q) => $q->publiclyVisible()->with(['photos', 'rates'])])]);
    }

    public function update(Request $request)
    {
        $agency = $request->user()->agency;
        abort_unless($request->user()->role === 'agency' && $agency, 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'], 'description' => ['nullable', 'string', 'max:3000'],
            'service_area' => ['nullable', 'string', 'max:180'], 'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'], 'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);
        if ($request->hasFile('logo')) $data['logo_path'] = ImageStorage::store($request->file('logo'), 'agencies');
        unset($data['logo']);
        $data['slug'] = Str::slug($data['name']).'-'.$agency->id;
        $data['status'] = 'pending';
        $agency->update($data);
        return back()->with('status', 'Profil de l’agence mis à jour. Il doit être vérifié à nouveau.');
    }
}
