<?php

namespace App\Listeners;

use App\Events\DiplomePretRetrait;
use App\Mail\DiplomePretRetraitMail;
use App\Models\Diplome;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

class SendDiplomePretRetraitEmail implements ShouldQueue
{
    use Queueable;

    public function handle(DiplomePretRetrait $event): void
    {
        $diplome = Diplome::with(['etudiant.user', 'etablissement'])->find($event->diplomeId);

        if ($diplome === null) {
            return;
        }

        $recipient = trim((string) $diplome->etudiant?->user?->email);

        if ($recipient === '') {
            return;
        }

        Mail::to($recipient)->send(new DiplomePretRetraitMail($diplome));
    }
}
