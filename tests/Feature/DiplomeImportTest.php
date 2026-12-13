<?php

namespace Tests\Feature;

use App\Enums\DiplomeStatut;
use App\Exports\DiplomeImportTemplateExport;
use App\Models\Diplome;
use App\Models\Etablissement;
use App\Models\Etudiant;
use App\Models\User;
use App\Services\DiplomeImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Tests\TestCase;

class DiplomeImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_supadmyn_can_access_diplome_import_page(): void
    {
        $agent = User::factory()->create(['role' => 'agent_scolarite']);

        $this->actingAs($agent)
            ->get(route('admin.diplome-import.index'))
            ->assertForbidden();

        $supadmyn = User::factory()->create(['role' => 'supadmyn']);

        $this->actingAs($supadmyn)
            ->get(route('admin.diplome-import.index'))
            ->assertOk()
            ->assertSee('Import Excel/CSV');
    }

    public function test_preview_validates_rows_and_reports_duplicates(): void
    {
        Storage::fake('local');

        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $student = Etudiant::factory()->create(['code_apogee' => 'APO-IMPORT-001']);
        $etablissement = Etablissement::factory()->create();
        Diplome::factory()->for($etablissement)->create(['numero_diplome' => 'DIP-EXISTING-001']);

        $response = $this->actingAs($supadmyn)->post(route('admin.diplome-import.preview'), [
            'file' => $this->csvUpload([
                $this->row('APO-IMPORT-001', $etablissement->id, 'DIP-VALID-001'),
                $this->row('APO-MISSING', $etablissement->id, 'DIP-MISSING-STUDENT'),
                $this->row('APO-IMPORT-001', $etablissement->id, 'DIP-EXISTING-001'),
                $this->row('APO-IMPORT-001', $etablissement->id, 'DIP-DUPLICATE-001'),
                $this->row('APO-IMPORT-001', $etablissement->id, 'DIP-DUPLICATE-001'),
            ]),
        ]);

        $response->assertOk()
            ->assertSee('DIP-VALID-001')
            ->assertSee('Aucun etudiant existant ne correspond a ce code Apogee.')
            ->assertSee('Numero de diplome deja existant.')
            ->assertSee('Numero de diplome duplique dans le fichier.');

        $preview = $response->viewData('preview');

        $this->assertSame(5, $preview['summary']['total']);
        $this->assertSame(1, $preview['summary']['valid']);
        $this->assertSame(4, $preview['summary']['invalid']);
        $this->assertSame($student->code_apogee, $preview['rows'][0]['normalized_data']['code_apogee']);
        Storage::disk('local')->assertExists('imports/diplomes/'.$preview['id'].'.json');
    }

    public function test_preview_accepts_xlsx_files(): void
    {
        Storage::fake('local');

        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        Etudiant::factory()->create(['code_apogee' => 'APO-XLSX-001']);
        $etablissement = Etablissement::factory()->create();

        $response = $this->actingAs($supadmyn)->post(route('admin.diplome-import.preview'), [
            'file' => $this->xlsxUpload([
                $this->row('APO-XLSX-001', $etablissement->id, 'DIP-XLSX-001'),
            ]),
        ]);

        $response->assertOk()->assertSee('DIP-XLSX-001');
        $this->assertSame(1, $response->viewData('preview')['summary']['valid']);
    }

    public function test_confirm_imports_only_valid_rows_and_creates_history(): void
    {
        Storage::fake('local');

        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $studentUser = User::factory()->create([
            'role' => 'etudiant',
            'firstname' => 'Sara',
            'name' => 'Alami',
        ]);
        Etudiant::factory()->for($studentUser, 'user')->create(['code_apogee' => 'APO-IMPORT-002']);
        $etablissement = Etablissement::factory()->create();

        $previewResponse = $this->actingAs($supadmyn)->post(route('admin.diplome-import.preview'), [
            'file' => $this->csvUpload([
                $this->row('APO-IMPORT-002', $etablissement->id, 'DIP-VALID-002', codeVerification: ''),
                $this->row('APO-UNKNOWN', $etablissement->id, 'DIP-INVALID-002'),
            ]),
        ]);
        $preview = $previewResponse->viewData('preview');

        $this->actingAs($supadmyn)
            ->post(route('admin.diplome-import.confirm'), ['import_id' => $preview['id']])
            ->assertRedirect(route('admin.diplome-import.index'));

        $this->assertDatabaseHas('diplomes', [
            'code_apogee' => 'APO-IMPORT-002',
            'identite_etudiant' => 'Sara Alami',
            'numero_diplome' => 'DIP-VALID-002',
            'etablissement_id' => $etablissement->id,
            'statut_actuel' => DiplomeStatut::IMPORTE->value,
        ]);
        $this->assertDatabaseMissing('diplomes', ['numero_diplome' => 'DIP-INVALID-002']);

        $diplome = Diplome::where('numero_diplome', 'DIP-VALID-002')->firstOrFail();
        $this->assertNotEmpty($diplome->code_verification);
        $this->assertDatabaseHas('historique_statuts', [
            'diplome_id' => $diplome->id,
            'statut' => DiplomeStatut::IMPORTE->value,
            'acteur_id' => $supadmyn->id,
        ]);
    }


    public function test_confirm_calculates_mentions_from_moyenne_and_ignores_manual_mention(): void
    {
        Storage::fake('local');

        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        Etudiant::factory()->create(['code_apogee' => 'APO-MENTION-001']);
        $etablissement = Etablissement::factory()->create();

        $previewResponse = $this->actingAs($supadmyn)->post(route('admin.diplome-import.preview'), [
            'file' => $this->legacyCsvUpload([
                $this->legacyRow('APO-MENTION-001', $etablissement->id, 'DIP-MENTION-1199', '11.99', 'Tres bien'),
                $this->legacyRow('APO-MENTION-001', $etablissement->id, 'DIP-MENTION-1200', '12', 'Passable'),
                $this->legacyRow('APO-MENTION-001', $etablissement->id, 'DIP-MENTION-1400', '14', 'Passable'),
                $this->legacyRow('APO-MENTION-001', $etablissement->id, 'DIP-MENTION-1600', '16', 'Passable'),
            ]),
        ]);
        $preview = $previewResponse->viewData('preview');

        $this->assertSame(4, $preview['summary']['valid']);

        $this->actingAs($supadmyn)
            ->post(route('admin.diplome-import.confirm'), ['import_id' => $preview['id']])
            ->assertRedirect(route('admin.diplome-import.index'));

        $this->assertDatabaseHas('diplomes', ['numero_diplome' => 'DIP-MENTION-1199', 'mention' => 'Passable']);
        $this->assertDatabaseHas('diplomes', ['numero_diplome' => 'DIP-MENTION-1200', 'mention' => 'Assez bien']);
        $this->assertDatabaseHas('diplomes', ['numero_diplome' => 'DIP-MENTION-1400', 'mention' => 'Bien']);
        $this->assertDatabaseHas('diplomes', ['numero_diplome' => 'DIP-MENTION-1600', 'mention' => 'Tres bien']);
    }

    public function test_preview_rejects_missing_or_invalid_moyennes(): void
    {
        Storage::fake('local');

        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        Etudiant::factory()->create(['code_apogee' => 'APO-MOY-001']);
        $etablissement = Etablissement::factory()->create();

        $response = $this->actingAs($supadmyn)->post(route('admin.diplome-import.preview'), [
            'file' => $this->csvUpload([
                $this->row('APO-MOY-001', $etablissement->id, 'DIP-MOY-EMPTY', moyenne: ''),
                $this->row('APO-MOY-001', $etablissement->id, 'DIP-MOY-LOW', moyenne: '9.99'),
                $this->row('APO-MOY-001', $etablissement->id, 'DIP-MOY-HIGH', moyenne: '20.01'),
                $this->row('APO-MOY-001', $etablissement->id, 'DIP-MOY-TEXT', moyenne: 'abc'),
            ]),
        ]);

        $response->assertOk()
            ->assertSee('Champ obligatoire vide: moyenne_generale.')
            ->assertSee('Moyenne generale invalide. Valeur attendue: entre 10 et 20.');

        $preview = $response->viewData('preview');

        $this->assertSame(4, $preview['summary']['total']);
        $this->assertSame(0, $preview['summary']['valid']);
        $this->assertSame(4, $preview['summary']['invalid']);
    }

    public function test_error_report_is_downloadable(): void
    {
        Storage::fake('local');

        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $etablissement = Etablissement::factory()->create();

        $previewResponse = $this->actingAs($supadmyn)->post(route('admin.diplome-import.preview'), [
            'file' => $this->csvUpload([
                $this->row('APO-NOT-FOUND', $etablissement->id, 'DIP-REPORT-001'),
            ]),
        ]);
        $preview = $previewResponse->viewData('preview');

        $this->actingAs($supadmyn)
            ->get(route('admin.diplome-import.report', $preview['id']))
            ->assertOk()
            ->assertDownload('rapport-erreurs-import-diplomes.csv');
    }

    public function test_template_can_be_downloaded(): void
    {
        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $template = new DiplomeImportTemplateExport();
        $headings = $template->headings();
        $exampleRow = $template->array()[0];

        $this->assertNotContains('mention', $headings);
        $this->assertCount(count($headings), $exampleRow);
        $this->assertSame('DIP-202XX-001', $exampleRow[array_search('numero_diplome', $headings, true)]);
        $this->assertSame('14.75', $exampleRow[array_search('moyenne_generale', $headings, true)]);
        $this->assertSame('Genie logiciel', $exampleRow[array_search('specialite', $headings, true)]);
        $this->assertSame('Service scolarite', $exampleRow[array_search('lieu_retrait', $headings, true)]);
        $this->assertSame('', $exampleRow[array_search('code_verification', $headings, true)]);

        $this->actingAs($supadmyn)
            ->get(route('admin.diplome-import.template'))
            ->assertOk()
            ->assertDownload('modele-import-diplomes.xlsx');
    }

    private function csvUpload(array $rows): UploadedFile
    {
        $lines = [implode(',', DiplomeImportService::HEADINGS)];

        foreach ($rows as $row) {
            $lines[] = implode(',', $row);
        }

        return UploadedFile::fake()->createWithContent('diplomes.csv', implode("\n", $lines));
    }

    private function legacyCsvUpload(array $rows): UploadedFile
    {
        $headings = [
            'code_apogee',
            'etablissement_id',
            'type_diplome',
            'annee_obtention',
            'numero_diplome',
            'mention',
            'moyenne_generale',
            'specialite',
            'date_delivrance',
            'lieu_retrait',
            'code_verification',
        ];
        $lines = [implode(',', $headings)];

        foreach ($rows as $row) {
            $lines[] = implode(',', $row);
        }

        return UploadedFile::fake()->createWithContent('anciens-diplomes.csv', implode("\n", $lines));
    }

    private function xlsxUpload(array $rows): UploadedFile
    {
        $payload = [DiplomeImportService::HEADINGS, ...$rows];
        $contents = Excel::raw(new class($payload) implements FromArray {
            public function __construct(private readonly array $payload)
            {
            }

            public function array(): array
            {
                return $this->payload;
            }
        }, ExcelFormat::XLSX);

        $path = tempnam(sys_get_temp_dir(), 'diplome_import_');
        file_put_contents($path, $contents);

        return new UploadedFile(
            $path,
            'diplomes.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    private function row(
        string $codeApogee,
        int|string $etablissementId,
        string $numeroDiplome,
        string $moyenne = '14.25',
        string $codeVerification = 'VERIF-IMPORT-001'
    ): array {
        return [
            $codeApogee,
            $etablissementId,
            'Licence',
            '2026',
            $numeroDiplome,
            $moyenne,
            'Genie logiciel',
            '2026-06-02',
            'Scolarite',
            $codeVerification === 'VERIF-IMPORT-001' ? $numeroDiplome.'-CODE' : $codeVerification,
        ];
    }

    private function legacyRow(
        string $codeApogee,
        int|string $etablissementId,
        string $numeroDiplome,
        string $moyenne,
        string $manualMention
    ): array {
        return [
            $codeApogee,
            $etablissementId,
            'Licence',
            '2026',
            $numeroDiplome,
            $manualMention,
            $moyenne,
            'Genie logiciel',
            '2026-06-02',
            'Scolarite',
            $numeroDiplome.'-CODE',
        ];
    }
}