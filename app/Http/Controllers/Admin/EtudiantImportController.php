<?php

namespace App\Http\Controllers\Admin;

use App\Exports\EtudiantImportTemplateExport;
use App\Http\Controllers\Controller;
use App\Services\EtudiantImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EtudiantImportController extends Controller
{
    public function __construct(private readonly EtudiantImportService $imports)
    {
    }

    public function preview(Request $request): View
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:10240'],
        ]);

        return view('admin.diplome-import.index', [
            'studentPreview' => $this->imports->preview($validated['file']),
            'activeImportTab' => 'students',
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'import_id' => ['required', 'string'],
        ]);

        $result = $this->imports->confirm($validated['import_id']);

        return redirect()
            ->route('admin.diplome-import.index')
            ->with('activeImportTab', 'students')
            ->with('status', $result['created'].' etudiant(s) importe(s). '.$result['skipped'].' ligne(s) ignoree(s). Mot de passe initial: password.');
    }

    public function template(): BinaryFileResponse
    {
        return Excel::download(new EtudiantImportTemplateExport(), 'modele-import-etudiants.xlsx');
    }

    public function report(string $importId): StreamedResponse
    {
        $csv = $this->imports->errorReportCsv($importId);
        abort_unless($csv !== null, 404);

        return response()->streamDownload(
            fn () => print $csv,
            'rapport-erreurs-import-etudiants.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }
}
