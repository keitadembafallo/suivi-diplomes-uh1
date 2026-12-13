<?php

namespace App\Services;

use App\Enums\DiplomeStatut;
use App\Imports\DiplomeRowsImport;
use App\Models\Diplome;
use App\Models\Etablissement;
use App\Models\Etudiant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class DiplomeImportService
{
    public const HEADINGS = [
        'code_apogee',
        'etablissement_id',
        'type_diplome',
        'annee_obtention',
        'numero_diplome',
        'moyenne_generale',
        'specialite',
        'date_delivrance',
        'lieu_retrait',
        'code_verification',
    ];

    private const REQUIRED_HEADINGS = [
        'code_apogee',
        'etablissement_id',
        'type_diplome',
        'annee_obtention',
        'numero_diplome',
        'moyenne_generale',
    ];

    private const STORAGE_DIR = 'imports/diplomes';

    public function preview(UploadedFile $file): array
    {
        $rows = $this->readRows($file);
        $importId = (string) Str::uuid();
        $preview = $this->buildPreview($rows, $importId);

        Storage::disk('local')->put(
            $this->previewPath($importId),
            json_encode($preview, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        return $preview;
    }

    public function storedPreview(string $importId): ?array
    {
        $path = $this->previewPath($importId);

        if (! Storage::disk('local')->exists($path)) {
            return null;
        }

        $preview = json_decode(Storage::disk('local')->get($path), true);

        return is_array($preview) ? $preview : null;
    }

    public function confirm(string $importId, User $actor): array
    {
        $preview = $this->storedPreview($importId);
        abort_unless($preview, 404);

        $validRows = collect($preview['rows'] ?? [])
            ->filter(fn (array $row): bool => ($row['status'] ?? null) === 'valid')
            ->values();

        $created = 0;

        DB::transaction(function () use ($validRows, $actor, &$created): void {
            foreach ($validRows as $row) {
                $data = $row['normalized_data'];
                $student = Etudiant::where('code_apogee', $data['code_apogee'])->firstOrFail();

                $diplome = Diplome::create([
                    'code_apogee' => $data['code_apogee'],
                    'identite_etudiant' => $data['identite_etudiant'],
                    'etudiant_id' => $student->id,
                    'etablissement_id' => $data['etablissement_id'],
                    'moyenne_generale' => $data['moyenne_generale'],
                    'statut_actuel' => DiplomeStatut::IMPORTE,
                    'lieu_retrait' => $data['lieu_retrait'] ?: null,
                    'type_diplome' => $data['type_diplome'],
                    'annee_obtention' => $data['annee_obtention'],
                    'specialite' => $data['specialite'] ?: null,
                    'numero_diplome' => $data['numero_diplome'],
                    'date_delivrance' => $data['date_delivrance'] ?: null,
                    'code_verification' => $data['code_verification'],
                    'transmis_par_president_at' => null,
                ]);

                $diplome->historiqueStatuts()->create([
                    'date' => now(),
                    'statut' => DiplomeStatut::IMPORTE,
                    'acteur_id' => $actor->id,
                    'commentaires' => 'Import initial du diplôme.',
                ]);

                $created++;
            }
        });

        return [
            'created' => $created,
            'skipped' => max(0, (int) ($preview['summary']['invalid'] ?? 0)),
            'summary' => $preview['summary'] ?? [],
        ];
    }

    public function errorReportCsv(string $importId): ?string
    {
        $preview = $this->storedPreview($importId);

        if (! $preview) {
            return null;
        }

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['ligne', 'statut', 'numero_diplome', 'code_apogee', 'erreurs']);

        foreach (($preview['rows'] ?? []) as $row) {
            if (($row['status'] ?? null) === 'valid') {
                continue;
            }

            fputcsv($handle, [
                $row['row_number'] ?? '',
                $row['status'] ?? '',
                $row['normalized_data']['numero_diplome'] ?? '',
                $row['normalized_data']['code_apogee'] ?? '',
                implode(' | ', $row['errors'] ?? []),
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    private function readRows(UploadedFile $file): array
    {
        $import = new DiplomeRowsImport();
        Excel::import($import, $file);

        return $import->rows();
    }

    private function buildPreview(array $rows, string $importId): array
    {
        if ($rows === []) {
            return [
                'id' => $importId,
                'summary' => ['total' => 0, 'valid' => 0, 'invalid' => 0, 'duplicates' => 0],
                'rows' => [],
                'global_errors' => ['Le fichier ne contient aucune ligne.'],
            ];
        }

        $headings = array_map(fn ($heading): string => $this->normalizeHeading($heading), array_shift($rows));
        $missingHeadings = array_values(array_diff(self::REQUIRED_HEADINGS, $headings));
        $normalizedRows = [];
        $fileDiplomeCounts = [];
        $fileVerificationCounts = [];

        foreach ($rows as $index => $rawRow) {
            if ($this->isEmptyRow($rawRow)) {
                continue;
            }

            $values = $this->associateRow($headings, $rawRow);
            $data = $this->normalizeRowData($values);

            $normalizedRows[] = [
                'row_number' => $index + 2,
                'normalized_data' => $data,
                'status' => 'pending',
                'errors' => [],
                'warnings' => [],
            ];

            if ($data['numero_diplome'] !== '') {
                $fileDiplomeCounts[$data['numero_diplome']] = ($fileDiplomeCounts[$data['numero_diplome']] ?? 0) + 1;
            }

            if ($data['code_verification'] !== '') {
                $fileVerificationCounts[$data['code_verification']] = ($fileVerificationCounts[$data['code_verification']] ?? 0) + 1;
            }
        }

        $students = Etudiant::with('user')
            ->whereIn('code_apogee', collect($normalizedRows)->pluck('normalized_data.code_apogee')->filter()->unique())
            ->get()
            ->keyBy('code_apogee');
        $etablissements = Etablissement::whereIn('id', collect($normalizedRows)->pluck('normalized_data.etablissement_id')->filter()->unique())->pluck('id')->all();
        $existingDiplomes = Diplome::whereIn('numero_diplome', collect($normalizedRows)->pluck('normalized_data.numero_diplome')->filter()->unique())->pluck('numero_diplome')->all();
        $existingCodes = Diplome::whereIn('code_verification', collect($normalizedRows)->pluck('normalized_data.code_verification')->filter()->unique())->pluck('code_verification')->all();

        foreach ($normalizedRows as &$row) {
            $data = $row['normalized_data'];
            $errors = [];

            foreach ($missingHeadings as $heading) {
                $errors[] = "Colonne obligatoire manquante: {$heading}.";
            }

            foreach (self::REQUIRED_HEADINGS as $heading) {
                if ($data[$heading] === '') {
                    $errors[] = "Champ obligatoire vide: {$heading}.";
                }
            }

            $student = $students->get($data['code_apogee']);
            if ($data['code_apogee'] !== '' && ! $student) {
                $errors[] = 'Aucun etudiant existant ne correspond a ce code Apogee.';
            }

            if ($student) {
                $data['identite_etudiant'] = $this->studentName($student) ?: $data['identite_etudiant'];
                $row['normalized_data'] = $data;
            }

            if ($data['etablissement_id'] !== '' && ! in_array((int) $data['etablissement_id'], $etablissements, true)) {
                $errors[] = 'Etablissement introuvable.';
            }

            if ($data['annee_obtention'] !== '' && ! preg_match('/^\d{4}$/', (string) $data['annee_obtention'])) {
                $errors[] = 'Annee obtention invalide.';
            }

            if ($data['moyenne_generale'] !== '' && (! is_numeric($data['moyenne_generale']) || (float) $data['moyenne_generale'] < 10 || (float) $data['moyenne_generale'] > 20)) {
                $errors[] = 'Moyenne generale invalide. Valeur attendue: entre 10 et 20.';
            }

            if ($data['date_delivrance'] !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $data['date_delivrance'])) {
                $errors[] = 'Date delivrance invalide. Format attendu: YYYY-MM-DD.';
            }

            if ($data['numero_diplome'] !== '' && in_array($data['numero_diplome'], $existingDiplomes, true)) {
                $errors[] = 'Numero de diplome deja existant.';
            }

            if ($data['numero_diplome'] !== '' && ($fileDiplomeCounts[$data['numero_diplome']] ?? 0) > 1) {
                $errors[] = 'Numero de diplome duplique dans le fichier.';
            }

            if ($data['code_verification'] !== '' && in_array($data['code_verification'], $existingCodes, true)) {
                $errors[] = 'Code verification deja existant.';
            }

            if ($data['code_verification'] !== '' && ($fileVerificationCounts[$data['code_verification']] ?? 0) > 1) {
                $errors[] = 'Code verification duplique dans le fichier.';
            }

            if ($data['code_verification'] === '') {
                $data['code_verification'] = $this->uniqueVerificationCode();
                $row['normalized_data'] = $data;
            }

            $row['errors'] = array_values(array_unique($errors));
            $row['status'] = $row['errors'] === [] ? 'valid' : 'invalid';
        }
        unset($row);

        $summary = [
            'total' => count($normalizedRows),
            'valid' => collect($normalizedRows)->where('status', 'valid')->count(),
            'invalid' => collect($normalizedRows)->where('status', 'invalid')->count(),
            'duplicates' => collect($normalizedRows)->filter(fn (array $row): bool => collect($row['errors'])->contains(fn (string $error): bool => str_contains($error, 'duplique') || str_contains($error, 'deja existant')))->count(),
        ];

        return [
            'id' => $importId,
            'summary' => $summary,
            'rows' => $normalizedRows,
            'global_errors' => $missingHeadings ? ['Le fichier ne respecte pas le template attendu.'] : [],
        ];
    }

    private function associateRow(array $headings, array $rawRow): array
    {
        $values = [];

        foreach ($headings as $index => $heading) {
            if ($heading !== '') {
                $values[$heading] = $rawRow[$index] ?? null;
            }
        }

        return $values;
    }

    private function normalizeRowData(array $row): array
    {
        $data = [];

        foreach (self::HEADINGS as $heading) {
            $data[$heading] = $this->normalizeValue($row[$heading] ?? '');
        }

        $data['etablissement_id'] = $data['etablissement_id'] !== '' ? (int) $data['etablissement_id'] : '';
        $data['annee_obtention'] = $data['annee_obtention'] !== '' ? (string) (int) $data['annee_obtention'] : '';
        $data['moyenne_generale'] = $data['moyenne_generale'] !== '' ? str_replace(',', '.', (string) $data['moyenne_generale']) : '';
        $data['date_delivrance'] = $this->normalizeDate($row['date_delivrance'] ?? '');
        $data['identite_etudiant'] = '';

        return $data;
    }

    private function normalizeHeading(mixed $heading): string
    {
        $heading = Str::ascii(Str::lower(trim((string) $heading)));
        $heading = preg_replace('/[^a-z0-9]+/', '_', $heading) ?: '';

        return trim($heading, '_');
    }

    private function normalizeValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_float($value) && floor($value) === $value) {
            return (string) (int) $value;
        }

        return trim((string) $value);
    }

    private function normalizeDate(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (is_numeric($value)) {
            return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        $value = trim((string) $value);
        $timestamp = strtotime($value);

        return $timestamp ? date('Y-m-d', $timestamp) : $value;
    }

    private function isEmptyRow(array $row): bool
    {
        return collect($row)->filter(fn ($value): bool => trim((string) $value) !== '')->isEmpty();
    }

    private function studentName(Etudiant $student): string
    {
        $user = $student->user;

        return trim(($user?->firstname ?? '').' '.($user?->name ?? ''));
    }

    private function uniqueVerificationCode(): string
    {
        do {
            $code = 'VERIF-'.Str::upper(Str::random(12));
        } while (Diplome::where('code_verification', $code)->exists());

        return $code;
    }

    private function previewPath(string $importId): string
    {
        return self::STORAGE_DIR.'/'.$importId.'.json';
    }
}
