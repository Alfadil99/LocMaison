<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Listing;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function listing(Request $request, Listing $listing)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected', 'suspended'])], 'rejection_reason' => ['nullable', 'required_if:status,rejected', 'string', 'max:1000']]);
        if ($data['status'] !== 'rejected') $data['rejection_reason'] = null;
        $listing->update($data);
        return back()->with('status', 'Modération de l’annonce enregistrée.');
    }

    public function agency(Request $request, Agency $agency)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected', 'suspended'])]]);
        $agency->update($data);
        if ($data['status'] === 'approved') $agency->user()->update(['status' => 'active']);
        return back()->with('status', 'Statut de l’agence mis à jour.');
    }

    public function review(Request $request, Review $review)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'hidden', 'rejected'])]]);
        $review->update($data);
        return back()->with('status', 'Avis modéré.');
    }

    public function user(Request $request, User $user)
    {
        abort_if($user->isAdmin(), 403);
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])]]);
        $user->update($data);
        return back()->with('status', 'Compte mis à jour.');
    }

    public function deleteUser(User $user)
    {
        abort_if($user->isAdmin(), 403, 'Un compte administrateur ne peut pas être supprimé depuis cette page.');
        $user->delete();
        return back()->with('status', 'Compte utilisateur supprimé.');
    }
}
