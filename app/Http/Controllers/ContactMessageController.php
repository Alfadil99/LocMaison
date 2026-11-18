<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ContactMessageController extends Controller
{
    public function store(Request $request): Response
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        ContactMessage::create($validated);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Votre message a bien été enregistré.'], 201);
        }

        return redirect()->route('contact')->with('status', 'Votre message a bien été enregistré.');
    }
}
