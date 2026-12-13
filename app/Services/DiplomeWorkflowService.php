<?php

namespace App\Services;

use App\Enums\DiplomeStatut;
use App\Events\DiplomePretRetrait;
use App\Models\Diplome;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DiplomeWorkflowService
{
    public function __construct(
        private readonly DiplomeAuthorizationService $authorization,
    ) {
    }

    public function transitionFor(Request $request, Diplome $diplome, string $action): array
    {
        $role = $request->user()->role;
        $statut = $diplome->statut_actuel;

        $allowed = match (true) {
            $role === 'agent_scolarite' && $this->authorization->belongsToAgentScolarite($request, $diplome) => [
                'corriger' => [DiplomeStatut::RENVOYE_CORRECTION, DiplomeStatut::CORRIGE],
                'renvoyer_correction' => [[DiplomeStatut::IMPORTE, DiplomeStatut::CORRIGE], DiplomeStatut::RENVOYE_CORRECTION, true],
                'verifier_etablissement' => [[DiplomeStatut::IMPORTE, DiplomeStatut::CORRIGE], DiplomeStatut::VERIFIE_ETABLISSEMENT],
                'transmettre_doyen' => [DiplomeStatut::VERIFIE_ETABLISSEMENT, DiplomeStatut::ENVOYE_DOYEN],
                'rendre_disponible' => [DiplomeStatut::ENVOYE_SCOLARITE, DiplomeStatut::PRET_RETRAIT],
                'remettre_etudiant' => [DiplomeStatut::PRET_RETRAIT, DiplomeStatut::REMIS_ETUDIANT],
            ],
            $role === 'doyen' && $this->authorization->belongsToDoyen($request, $diplome) => [
                'signer_doyen' => [DiplomeStatut::ENVOYE_DOYEN, DiplomeStatut::SIGNE_DOYEN],
                'renvoyer_correction' => [DiplomeStatut::ENVOYE_DOYEN, DiplomeStatut::RENVOYE_CORRECTION, true],
                'transmettre_presidence' => [DiplomeStatut::SIGNE_DOYEN, DiplomeStatut::ENVOYE_PRESIDENCE],
            ],
            $role === 'agent_presidence' && $this->authorization->belongsToAgentPresidence($request, $diplome) => [
                'recevoir_presidence' => [DiplomeStatut::ENVOYE_PRESIDENCE, DiplomeStatut::RECEPTIONNE_PRESIDENCE],
                'verifier_presidence' => [DiplomeStatut::RECEPTIONNE_PRESIDENCE, DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT],
                'renvoyer_correction' => [DiplomeStatut::RECEPTIONNE_PRESIDENCE, DiplomeStatut::RENVOYE_CORRECTION, true],
                'envoyer_scolarite' => [DiplomeStatut::SIGNE_PRESIDENT, DiplomeStatut::ENVOYE_SCOLARITE, false, true],
            ],
            $role === 'president' && $this->authorization->belongsToPresident($request, $diplome) => [
                'signer_president' => [DiplomeStatut::ATTENTE_SIGNATURE_PRESIDENT, DiplomeStatut::SIGNE_PRESIDENT],
                'transmettre_agent_presidence' => [DiplomeStatut::SIGNE_PRESIDENT, DiplomeStatut::SIGNE_PRESIDENT, false, false, true],
            ],
            default => [],
        };

        abort_unless(isset($allowed[$action]), 403);

        [$from, $to, $requiresMotif, $resetTransmission, $transmissionPresident] = array_pad($allowed[$action], 5, false);
        $from = is_array($from) ? $from : [$from];

        abort_unless(in_array($statut, $from, true), 422);

        if ($action === 'envoyer_scolarite') {
            abort_unless($diplome->transmis_par_president_at !== null, 422);
        }

        if ($action === 'transmettre_agent_presidence') {
            abort_unless($diplome->transmis_par_president_at === null, 422);
        }

        return [
            'statut' => $to,
            'requires_motif' => $requiresMotif,
            'reset_transmission_president' => $resetTransmission,
            'transmission_president' => $transmissionPresident,
            'commentaire' => $action === 'transmettre_agent_presidence'
                ? 'Diplôme transmis par le président à l’agent de présidence.'
                : null,
        ];
    }

    public function transition(Request $request, Diplome $diplome, string $action): void
    {
        $transition = $this->transitionFor($request, $diplome, $action);

        DB::transaction(function () use ($request, $diplome, $transition): void {
            $updates = ['statut_actuel' => $transition['statut']];

            if (($transition['transmission_president'] ?? false) === true) {
                $updates['transmis_par_president_at'] = now();
            }

            if (($transition['reset_transmission_president'] ?? false) === true) {
                $updates['transmis_par_president_at'] = null;
            }

            $diplome->update($updates);
            $diplome->historiqueStatuts()->create([
                'date' => now(),
                'statut' => $transition['statut'],
                'acteur_id' => $request->user()->id,
                'motif_rejet' => $request->input('motif_rejet'),
                'commentaires' => $transition['commentaire'] ?? null,
            ]);
        });

        if ($transition['statut'] === DiplomeStatut::PRET_RETRAIT) {
            event(new DiplomePretRetrait($diplome->id));
        }
    }
}
