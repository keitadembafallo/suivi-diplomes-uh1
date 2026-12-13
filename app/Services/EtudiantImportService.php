<?php

namespace App\Services;

use App\Imports\DiplomeRowsImport;
use App\Models\Etudiant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class EtudiantImportService
{
    public const HEADINGS = [
        'name',
        'firstname',
        'email',
        'num_telephone',
        'CNE',
        'CIN',
        'sexe',
        'situation_familiale',
        'code_apogee',
        'date_naissance',
        'pays_naissance',
        'nationalite',
        'adresse',
        'filiere',
        'photo',
        'date_inscription',
        'niveau_etude_actuel',
    ];

    private const FIELD_KEYS = [
        'name',
        'firstname',
        'email',
        'num_telephone',
        'cne',
        'cin',
        'sexe',
        'situation_familiale',
        'code_apogee',
        'date_naissance',
        'pays_naissance',
        'nationalite',
        'adresse',
        'filiere',
        'photo',
        'date_inscription',
        'niveau_etude_actuel',
    ];

    private const REQUIRED_HEADINGS = [
        'name',
        'firstname',
        'email',
        'cne',
        'cin',
        'sexe',
        'code_apogee',
        'date_naissance',
        'pays_naissance',
        'nationalite',
        'adresse',
        'filiere',
        'date_inscription',
        'niveau_etude_actuel',
    ];

    private const STORAGE_DIR = 'imports/etudiants';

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

    public function confirm(string $importId): array
    {
        $preview = $this->storedPreview($importId);
        abort_unless($preview, 404);

        $validRows = collect($preview['rows'] ?? [])
            ->filter(fn (array $row): bool => ($row['status'] ?? null) === 'valid')
            ->values();

        $created = 0;

        DB::transaction(function () use ($validRows, &$created): void {
            foreach ($validRows as $row) {
                $data = $row['normalized_data'];

                $user = User::create([
                    'name' => $data['name'],
                    'firstname' => $data['firstname'],
                    'num_telephone' => $data['num_telephone'] ?: null,
                    'email' => $data['email'],
                    'password' => Hash::make('password'),
                    'role' => 'etudiant',
                    'statut_compte' => true,
                ]);

                Etudiant::create([
                    'user_id' => $user->id,
                    'CNE' => $data['cne'],
                    'CIN' => $data['cin'],
                    'sexe' => $data['sexe'],
                    'situation_familiale' => $data['situation_familiale'] ?: null,
                    'code_apogee' => $data['code_apogee'],
                    'date_naissance' => $data['date_naissance'],
                    'pays_naissance' => $data['pays_naissance'],
                    'nationalite' => $data['nationalite'],
                    'adresse' => $data['adresse'],
                    'filiere' => $data['filiere'],
                    'photo' => $data['photo'] ?: null,
                    'date_inscription' => $data['date_inscription'],
                    'niveau_etude_actuel' => $data['niveau_etude_actuel'],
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
        fputcsv($handle, ['ligne', 'statut', 'email', 'code_apogee', 'CNE', 'CIN', 'erreurs']);

        foreach (($preview['rows'] ?? []) as $row) {
            if (($row['status'] ?? null) === 'valid') {
                continue;
            }

            fputcsv($handle, [
                $row['row_number'] ?? '',
                $row['status'] ?? '',
                $row['normalized_data']['email'] ?? '',
                $row['normalized_data']['code_apogee'] ?? '',
                $row['normalized_data']['cne'] ?? '',
                $row['normalized_data']['cin'] ?? '',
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
        $fileCounts = [
            'email' => [],
            'cne' => [],
            'cin' => [],
            'code_apogee' => [],
        ];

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

            foreach (array_keys($fileCounts) as $field) {
                if ($data[$field] !== '') {
                    $fileCounts[$field][$data[$field]] = ($fileCounts[$field][$data[$field]] ?? 0) + 1;
                }
            }
        }

        $existingEmails = User::whereIn('email', collect($normalizedRows)->pluck('normalized_data.email')->filter()->unique())->pluck('email')->all();
        $existingCne = Etudiant::whereIn('CNE', collect($normalizedRows)->pluck('normalized_data.cne')->filter()->unique())->pluck('CNE')->all();
        $existingCin = Etudiant::whereIn('CIN', collect($normalizedRows)->pluck('normalized_data.cin')->filter()->unique())->pluck('CIN')->all();
        $existingApogee = Etudiant::whereIn('code_apogee', collect($normalizedRows)->pluck('normalized_data.code_apogee')->filter()->unique())->pluck('code_apogee')->all();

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

            if ($data['email'] !== '' && ! filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Email invalide.';
            }

            if ($data['sexe'] !== '' && ! in_array($data['sexe'], ['Masculin', 'Feminin'], true)) {
                $errors[] = 'Sexe invalide. Valeurs attendues: Masculin ou Feminin.';
            }

            foreach (['date_naissance', 'date_inscription'] as $dateField) {
                if ($data[$dateField] !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $data[$dateField])) {
                    $errors[] = "{$dateField} invalide. Format attendu: YYYY-MM-DD.";
                }
            }

            if ($data['email'] !== '' && in_array($data['email'], $existingEmails, true)) {
                $errors[] = 'Email deja existant.';
            }

            if ($data['cne'] !== '' && in_array($data['cne'], $existingCne, true)) {
                $errors[] = 'CNE deja existant.';
            }

            if ($data['cin'] !== '' && in_array($data['cin'], $existingCin, true)) {
                $errors[] = 'CIN deja existant.';
            }

            if ($data['code_apogee'] !== '' && in_array($data['code_apogee'], $existingApogee, true)) {
                $errors[] = 'Code Apogee deja existant.';
            }

            foreach ([
                'email' => 'Email',
                'cne' => 'CNE',
                'cin' => 'CIN',
                'code_apogee' => 'Code Apogee',
            ] as $field => $label) {
                if ($data[$field] !== '' && ($fileCounts[$field][$data[$field]] ?? 0) > 1) {
                    $errors[] = "{$label} duplique dans le fichier.";
                }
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

        foreach (self::FIELD_KEYS as $field) {
            $data[$field] = $this->normalizeValue($row[$field] ?? '');
        }

        $data['email'] = Str::lower($data['email']);
        $data['date_naissance'] = $this->normalizeDate($row['date_naissance'] ?? '');
        $data['date_inscription'] = $this->normalizeDate($row['date_inscription'] ?? '');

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

    private function previewPath(string $importId): string
    {
        return self::STORAGE_DIR.'/'.$importId.'.json';
    }
}
