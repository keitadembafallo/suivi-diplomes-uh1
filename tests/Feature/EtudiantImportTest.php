<?php

namespace Tests\Feature;

use App\Models\Etudiant;
use App\Models\User;
use App\Services\EtudiantImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Tests\TestCase;

class EtudiantImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_supadmyn_can_preview_student_imports(): void
    {
        $agent = User::factory()->create(['role' => 'agent_scolarite']);

        $this->actingAs($agent)
            ->post(route('admin.etudiant-import.preview'), [
                'file' => $this->csvUpload([$this->row('student@example.com', 'CNE-001', 'CIN-001', 'APO-001')]),
            ])
            ->assertForbidden();
    }

    public function test_preview_validates_required_fields_existing_duplicates_and_file_duplicates(): void
    {
        Storage::fake('local');

        $supadmyn = User::factory()->create(['role' => 'supadmyn']);
        $existingUser = User::factory()->create(['role' => 'etudiant', 'email' => 'existing@example.com']);
        Etudiant::factory()->for($existingUser, 'user')->create([
            'CNE' => 'CNE-EXISTING',
            'CIN' => 'CIN-EXISTING',
            'code_apogee' => 'APO-EXISTING',
        ]);

        $response = $this->actingAs($supadmyn)->post(route('admin.etudiant-import.preview'), [
            'file' => $this->csvUpload([
                $this->row('valid@example.com', 'CNE-VALID', 'CIN-VALID', 'APO-VALID'),
                $this->row('', 'CNE-MISSING', 'CIN-MISSING', 'APO-MISSING'),
                $this->row('existing@example.com', 'CNE-EXISTING', 'CIN-EXISTING', 'APO-EXISTING'),
                $this->row('duplicate@example.com', 'CNE-DUP', 'CIN-DUP', 'APO-DUP'),
                $this->row('duplicate@example.com', 'CNE-DUP', 'CIN-DUP', 'APO-DUP'),
            ]),
        ]);

        $response->assertOk()
            ->assertSee('valid@example.com')
            ->assertSee('Champ obligatoire vide: email.')
            ->assertSee('Email deja existant.')
            ->assertSee('CNE deja existant.')
            ->assertSee('CIN deja existant.')
            ->assertSee('Code Apogee deja existant.')
            ->assertSee('Email duplique dans le fichier.');

        $preview = $response->viewData('studentPreview');

        $this->assertSame(5, $preview['summary']['total']);
        $this->assertSame(1, $preview['summary']['valid']);
        $this->assertSame(4, $preview['summary']['invalid']);
        Storage::disk('local')->assertExists('imports/etudiants/'.$preview['id'].'.json');
    }

    public function test_preview_accepts_xlsx_files(): void
    {
        Storage::fake('local');

        $supadmyn = User::factory()->create(['role' => 'supadmyn']);

        $response = $this->actingAs($supadmyn)->post(route('admin.etudiant-import.preview'), [
            'file' => $this->xlsxUpload([
                $this->row('xlsx@example.com', 'CNE-XLSX', 'CIN-XLSX', 'APO-XLSX'),
            ]),
        ]);

        $response->assertOk()->assertSee('xlsx@example.com');
        $this->assertSame(1, $response->viewData('studentPreview')['summary']['valid']);
    }

    public function test_confirm_imports_only_valid_students_with_default_password(): void
    {
        Storage::fake('local');

        $supadmyn = User::factory()->create(['role' => 'supadmyn']);

        $previewResponse = $this->actingAs($supadmyn)->post(route('admin.etudiant-import.preview'), [
            'file' => $this->csvUpload([
                $this->row('created@example.com', 'CNE-CREATED', 'CIN-CREATED', 'APO-CREATED'),
                $this->row('', 'CNE-INVALID', 'CIN-INVALID', 'APO-INVALID'),
            ]),
        ]);
        $preview = $previewResponse->viewData('studentPreview');

        $this->actingAs($supadmyn)
            ->post(route('admin.etudiant-import.confirm'), ['import_id' => $preview['id']])
            ->assertRedirect(route('admin.diplome-import.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'created@example.com',
            'name' => 'Alami',
            'firstname' => 'Sara',
            'role' => 'etudiant',
            'statut_compte' => true,
        ]);
        $this->assertDatabaseHas('etudiants', [
            'CNE' => 'CNE-CREATED',
            'CIN' => 'CIN-CREATED',
            'code_apogee' => 'APO-CREATED',
        ]);
        $this->assertDatabaseMissing('users', ['email' => '']);

        $createdUser = User::where('email', 'created@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('password', $createdUser->password));
        $this->assertTrue($createdUser->etudiant()->where('code_apogee', 'APO-CREATED')->exists());
    }

    public function test_error_report_is_downloadable(): void
    {
        Storage::fake('local');

        $supadmyn = User::factory()->create(['role' => 'supadmyn']);

        $previewResponse = $this->actingAs($supadmyn)->post(route('admin.etudiant-import.preview'), [
            'file' => $this->csvUpload([
                $this->row('', 'CNE-REPORT', 'CIN-REPORT', 'APO-REPORT'),
            ]),
        ]);
        $preview = $previewResponse->viewData('studentPreview');

        $this->actingAs($supadmyn)
            ->get(route('admin.etudiant-import.report', $preview['id']))
            ->assertOk()
            ->assertDownload('rapport-erreurs-import-etudiants.csv');
    }

    public function test_template_can_be_downloaded(): void
    {
        $supadmyn = User::factory()->create(['role' => 'supadmyn']);

        $this->actingAs($supadmyn)
            ->get(route('admin.etudiant-import.template'))
            ->assertOk()
            ->assertDownload('modele-import-etudiants.xlsx');
    }

    private function csvUpload(array $rows): UploadedFile
    {
        $lines = [implode(',', EtudiantImportService::HEADINGS)];

        foreach ($rows as $row) {
            $lines[] = implode(',', $row);
        }

        return UploadedFile::fake()->createWithContent('etudiants.csv', implode("\n", $lines));
    }

    private function xlsxUpload(array $rows): UploadedFile
    {
        $payload = [EtudiantImportService::HEADINGS, ...$rows];
        $contents = Excel::raw(new class($payload) implements FromArray {
            public function __construct(private readonly array $payload)
            {
            }

            public function array(): array
            {
                return $this->payload;
            }
        }, ExcelFormat::XLSX);

        $path = tempnam(sys_get_temp_dir(), 'etudiant_import_');
        file_put_contents($path, $contents);

        return new UploadedFile(
            $path,
            'etudiants.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    private function row(string $email, string $cne, string $cin, string $codeApogee): array
    {
        return [
            'Alami',
            'Sara',
            $email,
            '0600000000',
            $cne,
            $cin,
            'Feminin',
            'Celibataire',
            $codeApogee,
            '2004-06-02',
            'Maroc',
            'Marocaine',
            'Adresse exemple',
            'Genie logiciel',
            '',
            '2026-06-02',
            'Licence 3',
        ];
    }
}
