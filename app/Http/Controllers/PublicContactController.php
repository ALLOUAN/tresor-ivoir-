<?php

namespace App\Http\Controllers;

use App\Services\ContactMessages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PublicContactController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $result = app(ContactMessages::class)->submit($validated);

        if ($result === ContactMessages::UNCONFIGURED) {
            return redirect()->route('home')
                ->withInput()
                ->with('contact_error', 'Le formulaire de contact n’est pas encore configuré (e-mail de réception dans Administration → Coordonnées).');
        }

        if ($result === ContactMessages::SAVED) {
            return redirect()->route('home')
                ->withInput()
                ->with('contact_error', 'L’envoi e-mail a échoué, mais votre message a été enregistré : notre équipe pourra le consulter depuis l’administration.');
        }

        return redirect()->route('home')->with('contact_success', 'Votre message a bien été envoyé. Nous vous répondrons dès que possible.');
    }
}
