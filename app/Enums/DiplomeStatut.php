<?php

namespace App\Enums;

enum DiplomeStatut: string
{
    case IMPORTE = 'importé';
    case RENVOYE_CORRECTION = 'renvoyé pour correction';
    case CORRIGE = 'corrigé';
    case VERIFIE_ETABLISSEMENT = 'vérifié par établissement';
    case ENVOYE_DOYEN = 'envoyé pour signature Doyen/Directeur';
    case SIGNE_DOYEN = 'signé par le Doyen/Directeur';
    case ENVOYE_PRESIDENCE = 'envoyé à la présidence';
    case RECEPTIONNE_PRESIDENCE = 'diplôme réceptionné à la présidence';
    case ATTENTE_SIGNATURE_PRESIDENT = 'en attente de la signature du président';
    case SIGNE_PRESIDENT = 'signé par le président';
    case ENVOYE_SCOLARITE = 'envoyé à la scolarité';
    case PRET_RETRAIT = 'prêt à être retiré';
    case REMIS_ETUDIANT = "Remis à l'étudiant";

    public function badgeClass(): string
    {
        return match ($this) {
            self::IMPORTE => 'diplome-status-badge diplome-status-badge-imported',
            self::RENVOYE_CORRECTION => 'diplome-status-badge diplome-status-badge-returned',
            self::CORRIGE => 'diplome-status-badge diplome-status-badge-corrected',
            self::VERIFIE_ETABLISSEMENT => 'diplome-status-badge diplome-status-badge-verified',
            self::ENVOYE_DOYEN => 'diplome-status-badge diplome-status-badge-sent',
            self::SIGNE_DOYEN => 'diplome-status-badge diplome-status-badge-signed',
            self::ENVOYE_PRESIDENCE => 'diplome-status-badge diplome-status-badge-presidence',
            self::RECEPTIONNE_PRESIDENCE => 'diplome-status-badge diplome-status-badge-received',
            self::ATTENTE_SIGNATURE_PRESIDENT => 'diplome-status-badge diplome-status-badge-waiting',
            self::SIGNE_PRESIDENT => 'diplome-status-badge diplome-status-badge-president-signed',
            self::ENVOYE_SCOLARITE => 'diplome-status-badge diplome-status-badge-scolarite',
            self::PRET_RETRAIT => 'diplome-status-badge diplome-status-badge-ready',
            self::REMIS_ETUDIANT => 'diplome-status-badge diplome-status-badge-delivered',
        };
    }

    public function timelineClass(): string
    {
        return match ($this) {
            self::IMPORTE => 'secondary',
            self::RENVOYE_CORRECTION => 'danger',
            self::CORRIGE,
            self::VERIFIE_ETABLISSEMENT => 'info',
            self::ENVOYE_DOYEN,
            self::ENVOYE_PRESIDENCE,
            self::ENVOYE_SCOLARITE => 'primary',
            self::SIGNE_DOYEN,
            self::SIGNE_PRESIDENT,
            self::PRET_RETRAIT => 'success',
            self::RECEPTIONNE_PRESIDENCE => 'info',
            self::ATTENTE_SIGNATURE_PRESIDENT => 'warning',
            self::REMIS_ETUDIANT => 'dark',
        };
    }

    public function iconClass(): string
    {
        return match ($this) {
            self::IMPORTE => 'fas fa-file-import',
            self::RENVOYE_CORRECTION => 'fas fa-exclamation-circle',
            self::CORRIGE => 'fas fa-edit',
            self::VERIFIE_ETABLISSEMENT => 'fas fa-check',
            self::ENVOYE_DOYEN,
            self::ENVOYE_PRESIDENCE,
            self::ENVOYE_SCOLARITE => 'fas fa-paper-plane',
            self::SIGNE_DOYEN,
            self::SIGNE_PRESIDENT => 'fas fa-signature',
            self::RECEPTIONNE_PRESIDENCE => 'fas fa-inbox',
            self::ATTENTE_SIGNATURE_PRESIDENT => 'fas fa-clock',
            self::PRET_RETRAIT => 'fas fa-box-open',
            self::REMIS_ETUDIANT => 'fas fa-check-double',
        };
    }

    public function chartColor(): string
    {
        return match ($this) {
            self::IMPORTE => '#8a93a6',
            self::RENVOYE_CORRECTION => '#c96a62',
            self::CORRIGE => '#68a9c9',
            self::VERIFIE_ETABLISSEMENT => '#6fa47d',
            self::ENVOYE_DOYEN => '#5f75b8',
            self::SIGNE_DOYEN => '#5f9f78',
            self::ENVOYE_PRESIDENCE => '#7d6aa8',
            self::RECEPTIONNE_PRESIDENCE => '#6da8b8',
            self::ATTENTE_SIGNATURE_PRESIDENT => '#d2a14a',
            self::SIGNE_PRESIDENT => '#5fa98f',
            self::ENVOYE_SCOLARITE => '#5d83bd',
            self::PRET_RETRAIT => '#78b59a',
            self::REMIS_ETUDIANT => '#4d5568',
        };
    }

    public static function values(?array $cases = null): array
    {
        return array_map(
            fn (self $statut) => $statut->value,
            $cases ?? self::cases()
        );
    }

    public static function activeValues(): array
    {
        return self::values([
            self::IMPORTE,
            self::RENVOYE_CORRECTION,
            self::CORRIGE,
            self::VERIFIE_ETABLISSEMENT,
            self::ENVOYE_DOYEN,
            self::SIGNE_DOYEN,
            self::ENVOYE_PRESIDENCE,
            self::RECEPTIONNE_PRESIDENCE,
            self::ATTENTE_SIGNATURE_PRESIDENT,
            self::SIGNE_PRESIDENT,
            self::ENVOYE_SCOLARITE,
            self::PRET_RETRAIT,
        ]);
    }
}
