<?php

namespace App\Services;

use App\Mail\ContactFormMail;
use App\Models\ContactMessage;
use App\Models\SiteContactSetting;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Formulaire « Nous contacter », partagé par le site et l'application. */
class ContactMessages
{
    public const SENT = 'sent';

    /** Enregistré pour l'équipe, mais l'e-mail n'a pas pu partir. */
    public const SAVED = 'saved';

    /** Aucune adresse de réception configurée : rien n'est enregistré. */
    public const UNCONFIGURED = 'unconfigured';

    /** @param array{name: string, email: string, subject: string, message: string} $v */
    public function submit(array $v): string
    {
        $to = null;
        if (Schema::hasTable('site_contact_settings')) {
            $contact = SiteContactSetting::singleton();
            $to = $contact->contact_form_email ?: $contact->email_primary;
        }
        if (! $to) {
            return self::UNCONFIGURED;
        }

        if (Schema::hasTable('contact_messages')) {
            ContactMessage::query()->create([
                'name' => $v['name'], 'email' => $v['email'], 'subject' => $v['subject'], 'message' => $v['message'], 'status' => ContactMessage::STATUS_NEW,
            ]);
        }

        try {
            $copies = array_filter(array_map('trim', explode(',', (string) config('mail.contact_copy_to'))), fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL));
            $recipients = array_values(array_unique(array_map('strtolower', [$to, ...$copies])));

            Mail::to($recipients)->send(new ContactFormMail($v['name'], $v['email'], $v['subject'], $v['message']));
        } catch (Throwable $e) {
            report($e);

            return self::SAVED;
        }

        return self::SENT;
    }
}
